<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsappSetting;
use App\Services\ExecutiveSummaryService;
use App\Services\FonnteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_executive_summary_service_detects_unrecorded_logsheets(): void
    {
        $service = app(ExecutiveSummaryService::class);
        $data = $service->getData('2026-10-29');

        $this->assertFalse($data['all_completed']);
        $this->assertGreaterThan(0, $data['unrecorded_count']);
        $this->assertContains('Listrik AMR PLN Gedung', $data['unrecorded_items']);
        $this->assertContains('Air PDAM Gedung', $data['unrecorded_items']);
        $this->assertContains('Trafo & Sistem Pendingin Ruangan (AC)', $data['unrecorded_items']);
        $this->assertContains('kWh Meter PA (11/11 panel belum dicatat)', $data['unrecorded_items']);

        $message = $service->formatWhatsAppMessage('2026-10-29');
        $this->assertStringContainsString('EXECUTIVE SUMMARY & LOGSHEET PULSE', $message);
        $this->assertStringContainsString('PERINGATAN: LOGSHEET BELUM LENGKAP', $message);
        $this->assertStringContainsString('Listrik AMR PLN Gedung', $message);
        $this->assertStringContainsString('Trafo & Pendingin:', $message);
        $this->assertStringContainsString('kWh Meter PA:', $message);
    }

    public function test_artisan_command_dry_run_executes_successfully(): void
    {
        $this->artisan('whatsapp:send-daily-summary', ['--dry-run' => true])
            ->expectsOutputToContain('MODE DRY-RUN AKTIF')
            ->expectsOutputToContain('EXECUTIVE SUMMARY & LOGSHEET PULSE')
            ->assertExitCode(0);
    }

    public function test_fonnte_service_sends_http_request(): void
    {
        config([
            'services.fonnte.token'        => 'dummy_token_123',
            'services.fonnte.target_group' => '120363024823812933@g.us',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => true,
                'target' => ['120363024823812933@g.us'],
                'detail' => 'success',
            ], 200),
        ]);

        $fonnteService = app(FonnteService::class);
        $result = $fonnteService->sendMessage(null, 'Test message');

        $this->assertTrue($result['success']);
        $this->assertNull($result['error']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->hasHeader('Authorization', 'dummy_token_123')
                && $request['target'] === '120363024823812933@g.us';
        });
    }

    public function test_superadmin_can_access_whatsapp_settings(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($superadmin)->get(route('admin.whatsapp.settings'));
        $response->assertOk()
            ->assertViewIs('admin.whatsapp.settings')
            ->assertSee('Pengaturan Notifikasi WhatsApp');

        $responseAdmin = $this->actingAs($admin)->get(route('admin.whatsapp.settings'));
        $responseAdmin->assertOk()
            ->assertViewIs('admin.whatsapp.settings');
    }

    public function test_sidebar_displays_whatsapp_menu_for_superadmin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('gm.monitoring'));
        $response->assertOk();
        $response->assertSee('Pengaturan WhatsApp');
        $response->assertSee(route('admin.whatsapp.settings'));

        // Check GM does not see it
        $gm = User::factory()->create(['role' => 'gm']);
        $responseGm = $this->actingAs($gm)->get(route('gm.monitoring'));
        $responseGm->assertOk();
        $responseGm->assertDontSee(route('admin.whatsapp.settings'));
    }

    public function test_gm_and_other_roles_cannot_access_whatsapp_settings(): void
    {
        $gm = User::factory()->create(['role' => 'gm']);
        $teknisi = User::factory()->create(['role' => 'teknisi']);
        $spv = User::factory()->create(['role' => 'eng_spv']);

        $this->actingAs($gm)->get(route('admin.whatsapp.settings'))->assertForbidden();
        $this->actingAs($teknisi)->get(route('admin.whatsapp.settings'))->assertForbidden();
        $this->actingAs($spv)->get(route('admin.whatsapp.settings'))->assertForbidden();
    }

    public function test_superadmin_can_update_whatsapp_settings(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $payload = [
            'fonnte_token'      => '7vPVyswvCqqpoUqiPMa2_custom',
            'target_group_id'   => '120363999999999@g.us',
            'target_group_name' => 'Grup Testing Unit',
            'scheduled_time'    => '18:30',
            'is_active'         => '1',
            'send_to_group'     => '1',
            'send_to_numbers'   => '1',
            'header_template'   => '🏢 *HEADER KUSTOM*',
            'reminder_template' => '👉 Harap segera isi logsheet!',
            'success_template'  => 'Semua beres!',
            'footer_template'   => 'Footer kustom',
            'phone_numbers'     => [
                ['number' => '08123456789', 'name' => 'GM Bpk. Andi'],
                ['number' => '08987654321', 'name' => 'Spv Agus'],
            ],
        ];

        $response = $this->actingAs($superadmin)->put(route('admin.whatsapp.update'), $payload);

        $response->assertRedirect(route('admin.whatsapp.settings'))
            ->assertSessionHas('success');

        $setting = WhatsappSetting::getSetting();
        $this->assertEquals('7vPVyswvCqqpoUqiPMa2_custom', $setting->getFonnteToken());
        $this->assertEquals('120363999999999@g.us', $setting->target_group_id);
        $this->assertEquals('18:30', $setting->scheduled_time);
        $this->assertCount(2, $setting->target_phone_numbers);
        $this->assertEquals('628123456789', $setting->target_phone_numbers[0]['number']);
    }

    public function test_superadmin_can_trigger_test_send(): void
    {
        config([
            'services.fonnte.token' => 'dummy_token_123',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => true,
                'detail' => 'success',
            ], 200),
        ]);

        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($superadmin)->post(route('admin.whatsapp.test-send'), [
            'date'          => '2026-10-29',
            'send_mode'     => 'custom',
            'custom_target' => '08123456789',
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_superadmin_can_save_multiple_groups_with_select_unselect_options(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $payload = [
            'scheduled_time'    => '18:00',
            'is_active'         => '1',
            'send_to_group'     => '1',
            'send_to_numbers'   => '1',
            'groups'            => [
                ['id' => '120363001@g.us', 'name' => 'Grup Engineering', 'is_active' => '1'],
                ['id' => '120363002@g.us', 'name' => 'Grup Manajemen', 'is_active' => '1'],
                ['id' => '120363003@g.us', 'name' => 'Grup Vendor', 'is_active' => '0'], // unselected
            ],
            'phone_numbers'     => [
                ['number' => '08121111111', 'name' => 'Pak GM', 'is_active' => '1'],
                ['number' => '08122222222', 'name' => 'Pak Spv', 'is_active' => '0'], // unselected
            ],
        ];

        $response = $this->actingAs($superadmin)->put(route('admin.whatsapp.update'), $payload);
        $response->assertRedirect(route('admin.whatsapp.settings'))
            ->assertSessionHas('success');

        $setting = WhatsappSetting::getSetting();

        // Check stored groups
        $this->assertCount(3, $setting->target_groups);
        $this->assertEquals('120363001@g.us', $setting->target_groups[0]['id']);
        $this->assertTrue($setting->target_groups[0]['is_active']);
        $this->assertFalse($setting->target_groups[2]['is_active']);

        // Check active targets logic
        $activeGroups = $setting->getActiveGroups();
        $this->assertCount(2, $activeGroups);
        $this->assertEquals('120363001@g.us', $activeGroups[0]['id']);
        $this->assertEquals('120363002@g.us', $activeGroups[1]['id']);

        $activePhones = $setting->getActivePhoneNumbers();
        $this->assertCount(1, $activePhones);
        $this->assertEquals('628121111111', $activePhones[0]['number']);

        $allTargets = $setting->getAllActiveTargets();
        $this->assertCount(3, $allTargets);
        $this->assertContains('120363001@g.us', $allTargets);
        $this->assertContains('120363002@g.us', $allTargets);
        $this->assertNotContains('120363003@g.us', $allTargets);
        $this->assertContains('628121111111', $allTargets);
        $this->assertNotContains('628122222222', $allTargets);
    }

    public function test_web_cron_trigger_executes_scheduler_successfully(): void
    {
        $response = $this->get('/cron/trigger-schedule/kprbeta-cron-secret-2026');
        $response->assertOk()
            ->assertJson([
                'status'  => true,
                'message' => 'Laravel Scheduler executed successfully via Web-Cron',
            ]);

        // Invalid key must be rejected with 403
        $this->get('/cron/trigger-schedule/wrong-key')->assertForbidden();
    }

    public function test_sent_today_tracking_and_reset_today_flow(): void
    {
        $setting = WhatsappSetting::getSetting();
        $this->assertFalse($setting->isSentToday());

        $setting->markAsSentToday('SUCCESS');
        $setting->refresh();
        $this->assertTrue($setting->isSentToday());

        // Test Reset as Super Admin
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $response = $this->actingAs($superadmin)->post('/admin/whatsapp/reset-today');
        $response->assertRedirect();

        $setting->refresh();
        $this->assertFalse($setting->isSentToday());
        $this->assertNull($setting->last_sent_date);
    }

    public function test_scheduler_only_fires_within_15_minute_window_of_scheduled_time(): void
    {
        $setting = WhatsappSetting::getSetting();
        $setting->update([
            'is_active'        => true,
            'scheduled_time'   => '13:30',
            'last_sent_date'   => null,
            'last_sent_at'     => null,
            'last_sent_status' => null,
        ]);

        $schedule = app(\Illuminate\Console\Scheduling\Schedule::class);
        $events = collect($schedule->events())->filter(function ($event) {
            return str_contains((string) $event->description, 'Kirim executive summary harian');
        });
        $this->assertNotEmpty($events, 'Scheduled WhatsApp event must be registered');
        $event = $events->first();

        // 1. Sebelum jadwal (13:29 WIB) -> TIDAK BOLEH jalan
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 11, 28, 13, 29, 0, 'Asia/Jakarta'));
        $this->assertFalse($event->filtersPass(app()));

        // 2. Tepat pada jadwal (13:30 WIB) -> HARUS jalan
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 11, 28, 13, 30, 0, 'Asia/Jakarta'));
        $this->assertTrue($event->filtersPass(app()));

        // 3. Masih dalam toleransi jitter cron (13:35 WIB, belum terkirim) -> HARUS jalan
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 11, 28, 13, 35, 0, 'Asia/Jakarta'));
        $this->assertTrue($event->filtersPass(app()));

        // 4. Di luar toleransi jadwal (21:34 WIB / malam hari) -> TIDAK BOLEH nyasar kirim
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 11, 28, 21, 34, 0, 'Asia/Jakarta'));
        $this->assertFalse($event->filtersPass(app()));

        // 5. Setelah 15 menit berlalu (13:46 WIB) -> TIDAK BOLEH jalan
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 11, 28, 13, 46, 0, 'Asia/Jakarta'));
        $this->assertFalse($event->filtersPass(app()));

        // 6. Jika sudah terkirim hari ini pada 13:30, maka di 13:31 TIDAK BOLEH jalan ulang
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 11, 28, 13, 31, 0, 'Asia/Jakarta'));
        $setting->markAsSentToday('SUCCESS');
        $this->assertFalse($event->filtersPass(app()));

        \Carbon\Carbon::setTestNow();
    }

    public function test_daily_summary_command_never_sends_more_than_once_per_day(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            'https://api.fonnte.com/send' => \Illuminate\Support\Facades\Http::response(['status' => true, 'detail' => 'sent'], 200),
        ]);

        $setting = WhatsappSetting::getSetting();
        $setting->update([
            'fonnte_token'     => 'dummy-token-123',
            'target_group_id'  => '120363001@g.us',
            'target_groups'    => [['id' => '120363001@g.us', 'name' => 'Grup KPR', 'is_active' => true]],
            'send_to_group'    => true,
            'send_to_numbers'  => false,
            'is_active'        => true,
            'last_sent_date'   => null,
            'last_sent_at'     => null,
            'last_sent_status' => null,
        ]);

        // Eksekusi pertama hari ini -> harus mengirim tepat 1x ke Fonnte
        $this->artisan('whatsapp:send-daily-summary')->assertSuccessful();
        \Illuminate\Support\Facades\Http::assertSentCount(1);

        // Eksekusi kedua pada hari yang sama -> harus dilewati (tetap total 1 request HTTP!)
        $this->artisan('whatsapp:send-daily-summary')->assertSuccessful();
        \Illuminate\Support\Facades\Http::assertSentCount(1);

        // Simulasikan kasus PROCESSING tersisa dari pukul 13:30, dicek ulang 3 menit kemudian pukul 13:33 -> TETAP harus diblok!
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 11, 29, 13, 33, 2, 'Asia/Jakarta'));
        $setting->update([
            'scheduled_time'   => '13:30',
            'last_sent_date'   => '2026-11-29',
            'last_sent_at'     => \Carbon\Carbon::create(2026, 11, 29, 13, 30, 2, 'Asia/Jakarta'),
            'last_sent_status' => 'PROCESSING',
        ]);

        $schedule = app(\Illuminate\Console\Scheduling\Schedule::class);
        $event = collect($schedule->events())->first(fn ($e) => str_contains((string) $e->description, 'Kirim executive summary harian'));
        $this->assertFalse($event->filtersPass(app()));

        $this->artisan('whatsapp:send-daily-summary')->assertSuccessful();
        \Illuminate\Support\Facades\Http::assertSentCount(1);

        \Carbon\Carbon::setTestNow();
    }

    public function test_executive_summary_includes_trafo_kwh_pa_and_all_completed_status(): void
    {
        $teknisi = User::factory()->create(['role' => 'teknisi', 'name' => 'Budi Teknisi']);
        $date = '2026-12-20';
        $prevDate = '2026-12-19';

        // 1. Gedung AMR PLN & Air PDAM
        \App\Models\MeterReading::create([
            'tanggal'     => $date,
            'user_id'     => $teknisi->id,
            'stand_lwbp'  => 100.5,
            'stand_wbp'   => 20.0,
            'stand_air'   => 500.0,
        ]);

        // 2. Water Public Area (3 meter)
        foreach (\App\Models\PublicAreaMeterReading::waterMeters() as $key => $meta) {
            \App\Models\PublicAreaMeterReading::create([
                'tanggal'     => $date,
                'category'    => 'water',
                'meter_key'   => $key,
                'meter_name'  => $meta['name'],
                'unit'        => $meta['unit'],
                'stand_meter' => 120.5,
                'user_id'     => $teknisi->id,
            ]);
        }

        // 3. LVSB
        \App\Models\PublicAreaLvsbReading::create([
            'tanggal'  => $date,
            'user_id'  => $teknisi->id,
            'readings' => [
                'incoming_trafo' => ['voltage_3p' => 399.5, 'current' => 820.0, 'power_factor' => 0.96],
            ],
        ]);

        // 4. MVSB 20kV
        \App\Models\PublicAreaMvsbReading::create([
            'tanggal'      => $date,
            'user_id'      => $teknisi->id,
            'voltage_20kv' => 20400,
            'current'      => 22.5,
        ]);

        // 5. Trafo & Ruang Pendingin (AC)
        \App\Models\PublicAreaTrafoReading::create([
            'tanggal'           => $date,
            'user_id'           => $teknisi->id,
            'trafo_a_suhu_ch1'  => 58.5,
            'trafo_a_suhu_ch2'  => 62.0,
            'trafo_a_suhu_ch3'  => 60.5,
            'trafo_a_status'    => 'ON',
            'trafo_a_noise'     => 'Normal',
            'trafo_a_vrt_status'=> 'Normal',
            'trafo_a_vrt_mode'  => 'Auto',
            'trafo_b_suhu_ch1'  => 55.0,
            'trafo_b_suhu_ch2'  => 57.5,
            'trafo_b_suhu_ch3'  => 56.0,
            'trafo_b_status'    => 'ON',
            'trafo_b_noise'     => 'Normal',
            'trafo_b_vrt_status'=> 'Normal',
            'trafo_b_vrt_mode'  => 'Auto',
            'ac_status'         => 'ON',
            'ac_mode'           => 'Cool',
            'ac_unit_beroperasi'=> 2,
            'ac_set_point_suhu' => 20.0,
            'ac_suhu_ruangan'   => 21.5,
        ]);

        // 6. kWh Meter PA (11 Panel) + stand kemarin untuk 1 panel guna verifikasi delta presisi
        $kwhMeters = \App\Models\PublicAreaMeterReading::kwhPaMeters();
        \App\Models\PublicAreaMeterReading::create([
            'tanggal'     => $prevDate,
            'category'    => 'kwh_pa',
            'meter_key'   => 'db_lp_roof_60',
            'meter_name'  => $kwhMeters['db_lp_roof_60']['name'],
            'unit'        => $kwhMeters['db_lp_roof_60']['unit'],
            'stand_meter' => 1000.25,
            'user_id'     => $teknisi->id,
        ]);
        foreach ($kwhMeters as $key => $meta) {
            \App\Models\PublicAreaMeterReading::create([
                'tanggal'     => $date,
                'category'    => 'kwh_pa',
                'meter_key'   => $key,
                'meter_name'  => $meta['name'],
                'unit'        => $meta['unit'],
                'stand_meter' => $key === 'db_lp_roof_60' ? 1050.75 : 500.125,
                'user_id'     => $teknisi->id,
            ]);
        }

        // 7. Daily Log Book
        \App\Models\DailyLogBook::create([
            'tanggal'     => $date,
            'user_id'     => $teknisi->id,
            'jam_mulai'   => '08:00',
            'jam_selesai' => '09:30',
            'lokasi'      => 'Ruang Trafo',
            'deskripsi'   => 'Pengecekan rutin suhu trafo dan panel PA',
            'status'      => 'Done',
            'foto_awal'   => 'daily-log/dummy1.jpg',
            'foto_proses' => 'daily-log/dummy2.jpg',
            'foto_akhir'  => 'daily-log/dummy3.jpg',
        ]);

        $service = app(ExecutiveSummaryService::class);
        $data = $service->getData($date);

        $this->assertTrue($data['all_completed']);
        $this->assertEquals(0, $data['unrecorded_count']);
        $this->assertTrue($data['is_trafo_recorded']);
        $this->assertEquals(11, $data['pa_kwh_recorded_count']);

        $message = $service->formatWhatsAppMessage($date);
        $this->assertStringContainsString('STATUS PENCATATAN LOGSHEET: LENGKAP', $message);
        $this->assertStringContainsString('Trafo & Pendingin:', $message);
        $this->assertStringContainsString('62,0°C (ON)', $message);
        $this->assertStringContainsString('kWh Meter PA:', $message);
        $this->assertStringContainsString('11/11 Panel Lengkap', $message);
        $this->assertStringContainsString('Rincian kWh Meter PA (11/11 Panel):', $message);
        $this->assertStringContainsString('DB LP ROOF Lt 60: 50,5 kWh', $message);
        $this->assertStringContainsString('Rincian Trafo & Pendingin Ruangan (AC):', $message);
        $this->assertStringContainsString('Ruang Pendingin (AC):', $message);
    }
}
