<?php

namespace Tests\Feature;

use App\Models\PublicAreaMeterReading;
use App\Models\User;
use App\Services\ExcelReaderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KwhMeterPaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createFakePng(string $name = 'panel.png'): UploadedFile
    {
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        return UploadedFile::fake()->createWithContent($name, base64_decode($base64));
    }

    public function test_sidebar_renders_kwh_meter_pa_below_trafo_for_all_roles_including_gm(): void
    {
        foreach (['admin', 'eng_spv', 'teknisi', 'eng_admin', 'gm', 'user'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $res = $this->actingAs($user)->get(route('public-area.kwh-pa.index'));
            $res->assertOk();

            $content = $res->getContent();
            $kwhPaNavPos = strpos($content, route('public-area.kwh-pa.index'));
            $this->assertNotFalse($kwhPaNavPos, "Menu kWh Meter PA harus tampil untuk role {$role}");
            $res->assertSee('kWh Meter PA');

            if ($role !== 'gm') {
                $trafoNavPos = strpos($content, route('public-area.trafo.index'));
                $this->assertNotFalse($trafoNavPos);
                $this->assertGreaterThan($trafoNavPos, $kwhPaNavPos, "Menu kWh Meter PA harus berada di bawah Trafo untuk role {$role}");
            } else {
                // GM tidak melihat Trafo, tetapi tetap dapat membuka kWh Meter PA secara view-only
                $res->assertDontSee('Form Input Stand');
                $res->assertSee('Mode Lihat (General Manager)');
            }
        }

        // Hub Public Area juga menampilkan kartu kWh Meter PA untuk semua role termasuk GM
        $gm = User::factory()->create(['role' => 'gm']);
        $this->actingAs($gm)->get(route('public-area.index'))
            ->assertOk()
            ->assertSee('kWh Meter PA')
            ->assertSee(route('public-area.kwh-pa.index'), false);
    }

    public function test_all_eleven_meters_preserve_mixed_units_and_seven_decimal_precision(): void
    {
        $meters = PublicAreaMeterReading::kwhPaMeters();
        $this->assertCount(11, $meters);
        $this->assertSame('GWh', $meters['db_lift_service_brs_60']['unit']);
        $this->assertSame('GWh', $meters['db_lift_private_brp_60']['unit']);
        $this->assertSame('kWh', $meters['db_lp_roof_60']['unit']);
        $this->assertSame('kWh', $meters['db_vac_roof_60']['unit']);
        $this->assertSame('MWh', $meters['db_lift_hyundai_12']['unit']);
        $this->assertSame('kWh', $meters['db_lampu_penerangan_12']['unit']);
        $this->assertSame('kWh', $meters['panel_lampu_facade_12']['unit']);
        $this->assertSame('kWh', $meters['mp_power_socket_11']['unit']);
        $this->assertSame('MWh', $meters['main_panel_11']['unit']);
        $this->assertSame('kWh', $meters['db_outdoor_ac_sky_9']['unit']);
        $this->assertSame('kWh', $meters['db_landing_hyundai_b1_10']['unit']);

        $spv = User::factory()->create(['role' => 'eng_spv']);
        $yesterday = now()->subDay()->toDateString();

        PublicAreaMeterReading::create([
            'tanggal' => $yesterday,
            'category' => 'kwh_pa',
            'meter_key' => 'db_lift_service_brs_60',
            'meter_name' => $meters['db_lift_service_brs_60']['name'],
            'unit' => 'GWh',
            'stand_meter' => 2.2291776,
            'user_id' => $spv->id,
        ]);

        $teknisi = User::factory()->create(['role' => 'teknisi']);
        $indexRes = $this->actingAs($teknisi)->get(route('public-area.kwh-pa.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('2,2291776');
        $indexRes->assertSee('GWh');
        $indexRes->assertSee('MWh');
        $indexRes->assertSee('kWh');

        // Teknisi input hari ini dengan angka aktual 9 desimal (bebas panjang koma) menggunakan koma atau titik
        $storeRes = $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_lift_service_brs_60',
            'stand_meter' => '2,229528645',
            'foto' => $this->createFakePng('brs.png'),
        ]);
        $storeRes->assertRedirect(route('public-area.kwh-pa.index'));

        $saved = PublicAreaMeterReading::where('category', 'kwh_pa')
            ->where('meter_key', 'db_lift_service_brs_60')
            ->whereDate('tanggal', today()->toDateString())
            ->first();

        $this->assertNotNull($saved);
        $this->assertEqualsWithDelta(2.229528645, (float) $saved->stand_meter, 0.000000001);
        $this->assertNotNull($saved->foto);

        // Panel bertipe kWh juga bebas lebih dari 1 desimal (mis. 3 desimal aktual) & integer (0 desimal)
        $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_vac_roof_60',
            'stand_meter' => '608013.525',
            'foto' => $this->createFakePng('vac.png'),
        ])->assertRedirect(route('public-area.kwh-pa.index'));

        $vacSaved = PublicAreaMeterReading::where('category', 'kwh_pa')
            ->where('meter_key', 'db_vac_roof_60')
            ->whereDate('tanggal', today()->toDateString())
            ->first();
        $this->assertEqualsWithDelta(608013.525, (float) $vacSaved->stand_meter, 0.0001);
        $this->actingAs($spv)->get(route('public-area.kwh-pa.index'))
            ->assertOk()
            ->assertSee('2,229528645')
            ->assertSee('608.013,525');

        // Regresi artefak IEEE-754 float: angka 1 desimal seperti .9 / .1 / .3 harus tampil persis tanpa .900000000023
        $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_lampu_penerangan_12',
            'stand_meter' => '471092.1',
            'foto' => $this->createFakePng('lampu12.png'),
        ])->assertRedirect(route('public-area.kwh-pa.index'));

        $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'mp_power_socket_11',
            'stand_meter' => '138039,3',
            'foto' => $this->createFakePng('socket11.png'),
        ])->assertRedirect(route('public-area.kwh-pa.index'));

        $this->assertSame('612.025,9', PublicAreaMeterReading::formatActualValue(612025.9));
        $this->assertSame('612025.9', PublicAreaMeterReading::formatActualValue('612025.900000000000', true));
        $this->assertSame('0.3', PublicAreaMeterReading::decimalSub('612026.200000000000', '612025.900000000000'));

        $spvView = $this->actingAs($spv)->get(route('public-area.kwh-pa.index'));
        $spvView->assertOk()
            ->assertSee('471.092,1')
            ->assertDontSee('471.092,099999999977')
            ->assertSee('138.039,3')
            ->assertDontSee('138.039,299999999988');
    }

    public function test_teknisi_is_restricted_to_today_new_input_and_cannot_go_below_prev_stand(): void
    {
        $teknisi = User::factory()->create(['role' => 'teknisi']);
        $spv = User::factory()->create(['role' => 'eng_spv']);
        $yesterday = now()->subDay()->toDateString();

        PublicAreaMeterReading::create([
            'tanggal' => $yesterday,
            'category' => 'kwh_pa',
            'meter_key' => 'db_lift_hyundai_12',
            'meter_name' => 'DB Lift Hyundai Lt 12',
            'unit' => 'MWh',
            'stand_meter' => 1.0154493,
            'user_id' => $spv->id,
        ]);

        // Gagal jika input lebih kecil dari acuan stand sebelumnya
        $badRes = $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_lift_hyundai_12',
            'stand_meter' => '1.0150000',
            'foto' => $this->createFakePng('hyundai.png'),
        ]);
        $badRes->assertSessionHasErrors('stand_meter');

        // Teknisi WAJIB melampirkan foto (ditolak baik lewat form biasa maupun JSON offline sync)
        $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_lift_hyundai_12',
            'stand_meter' => '1.0156123',
        ])->assertSessionHasErrors('foto');

        $this->actingAs($teknisi)->postJson(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_lift_hyundai_12',
            'stand_meter' => '1.0156123',
        ])->assertStatus(422)->assertJsonStructure(['message']);

        // Form Teknisi menandai photo-required=1 serta menyediakan kamera langsung (capture="environment") & galeri
        $this->actingAs($teknisi)->get(route('public-area.kwh-pa.create', 'db_lift_hyundai_12'))
            ->assertOk()
            ->assertSee('data-photo-required="1"', false)
            ->assertSee('capture="environment"', false);

        // Berhasil jika input lebih besar/sama dengan acuan stand sebelumnya + foto
        $okRes = $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_lift_hyundai_12',
            'stand_meter' => '1.0156123',
            'foto' => $this->createFakePng('hyundai_ok.png'),
        ]);
        $okRes->assertRedirect();

        // Super Admin dapat menginput nilai kWh saja TANPA foto
        $superAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($superAdmin)->get(route('public-area.kwh-pa.create', 'db_outdoor_ac_sky_9'))
            ->assertOk()
            ->assertSee('data-photo-required="0"', false);

        $this->actingAs($superAdmin)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_outdoor_ac_sky_9',
            'stand_meter' => '133634.8',
        ])->assertRedirect(route('public-area.kwh-pa.index'));

        $adminSaved = PublicAreaMeterReading::where('category', 'kwh_pa')
            ->where('meter_key', 'db_outdoor_ac_sky_9')
            ->whereDate('tanggal', today()->toDateString())
            ->first();
        $this->assertNotNull($adminSaved);
        $this->assertNull($adminSaved->foto);
        $this->assertEqualsWithDelta(133634.8, (float) $adminSaved->stand_meter, 0.0001);

        $todayReading = PublicAreaMeterReading::where('category', 'kwh_pa')
            ->where('meter_key', 'db_lift_hyundai_12')
            ->whereDate('tanggal', today()->toDateString())
            ->first();
        $this->assertNotNull($todayReading);

        // Teknisi dilarang mengedit ulang, backdate, verifikasi, hapus, atau ekspor
        $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_lift_hyundai_12',
            'stand_meter' => '1.0159000',
            'foto' => $this->createFakePng('dup.png'),
        ])->assertForbidden();

        $this->actingAs($teknisi)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_vac_roof_60',
            'tanggal_pencatatan' => $yesterday,
            'stand_meter' => '612025.9',
            'foto' => $this->createFakePng('back.png'),
        ])->assertForbidden();

        $this->actingAs($teknisi)->get(route('public-area.kwh-pa.edit', $todayReading))->assertForbidden();
        $this->actingAs($teknisi)->put(route('public-area.kwh-pa.update', $todayReading), [])->assertForbidden();
        $this->actingAs($teknisi)->get(route('public-area.kwh-pa.manual'))->assertForbidden();
        $this->actingAs($teknisi)->post(route('public-area.kwh-pa.manual.store'), [])->assertForbidden();
        $this->actingAs($teknisi)->post(route('public-area.kwh-pa.verify', $todayReading))->assertForbidden();
        $this->actingAs($teknisi)->delete(route('public-area.kwh-pa.destroy', $todayReading))->assertForbidden();
        $this->actingAs($teknisi)->get(route('public-area.kwh-pa.excel'))->assertForbidden();
    }

    public function test_gm_is_view_only_and_cannot_input_edit_manual_or_delete(): void
    {
        $gm = User::factory()->create(['role' => 'gm']);
        $spv = User::factory()->create(['role' => 'eng_spv']);

        $reading = PublicAreaMeterReading::create([
            'tanggal' => today()->toDateString(),
            'category' => 'kwh_pa',
            'meter_key' => 'db_vac_roof_60',
            'meter_name' => 'DB VAC ROOF Lt 60',
            'unit' => 'kWh',
            'stand_meter' => 612025.9,
            'user_id' => $spv->id,
        ]);

        // GM hanya bisa melihat & mengunduh laporan
        $this->actingAs($gm)->get(route('public-area.kwh-pa.index'))->assertOk();
        $this->actingAs($gm)->get(route('public-area.kwh-pa.show', $reading))->assertOk();
        $this->actingAs($gm)->get(route('public-area.kwh-pa.excel'))->assertOk();

        // GM diblokir pada semua aksi tulis/input/edit/manual/hapus
        $this->actingAs($gm)->get(route('public-area.kwh-pa.create', 'db_vac_roof_60'))->assertForbidden();
        $this->actingAs($gm)->post(route('public-area.kwh-pa.store'), [
            'meter_key' => 'db_vac_roof_60',
            'stand_meter' => '612100.0',
        ])->assertForbidden();
        $this->actingAs($gm)->get(route('public-area.kwh-pa.edit', $reading))->assertForbidden();
        $this->actingAs($gm)->put(route('public-area.kwh-pa.update', $reading), [])->assertForbidden();
        $this->actingAs($gm)->get(route('public-area.kwh-pa.manual'))->assertForbidden();
        $this->actingAs($gm)->post(route('public-area.kwh-pa.manual.store'), [])->assertForbidden();
        $this->actingAs($gm)->post(route('public-area.kwh-pa.verify', $reading))->assertForbidden();
        $this->actingAs($gm)->delete(route('public-area.kwh-pa.destroy', $reading))->assertForbidden();
    }

    public function test_spv_and_super_admin_can_edit_and_input_backdated_entries_and_export_excel(): void
    {
        foreach (['eng_spv', 'admin'] as $idx => $role) {
            $actor = User::factory()->create(['role' => $role]);
            $targetDate = now()->subDays(3 + $idx)->toDateString();

            // 1. Akses form Input Terlewat & API referensi
            $this->actingAs($actor)->get(route('public-area.kwh-pa.manual', ['tanggal' => $targetDate]))->assertOk();
            $this->actingAs($actor)->getJson(route('public-area.kwh-pa.manual.reference', ['tanggal' => $targetDate]))
                ->assertOk()
                ->assertJsonStructure(['tanggal', 'meters' => ['db_lift_service_brs_60', 'db_lift_hyundai_12']]);

            // 2. Simpan Input Terlewat multi-panel pada tanggal lampau
            $resManual = $this->actingAs($actor)->post(route('public-area.kwh-pa.manual.store'), [
                'tanggal' => $targetDate,
                'stands' => [
                    'db_lift_service_brs_60' => '2.2309640',
                    'db_vac_roof_60' => '609061.6',
                    'db_lift_hyundai_12' => '1.0131622',
                ],
                'catatan' => [
                    'db_lift_service_brs_60' => "Backdate oleh {$role}",
                ],
            ]);
            $resManual->assertRedirect();

            $saved = PublicAreaMeterReading::where('category', 'kwh_pa')
                ->where('meter_key', 'db_lift_service_brs_60')
                ->whereDate('tanggal', $targetDate)
                ->first();
            $this->assertNotNull($saved);
            $this->assertEqualsWithDelta(2.2309640, (float) $saved->stand_meter, 0.0000001);

            // 3. Edit & Update data
            $this->actingAs($actor)->get(route('public-area.kwh-pa.edit', $saved))->assertOk();
            $resUpdate = $this->actingAs($actor)->put(route('public-area.kwh-pa.update', $saved), [
                'tanggal' => $targetDate,
                'stand_meter' => '2.2310005',
                'catatan' => "Edited oleh {$role}",
            ]);
            $resUpdate->assertRedirect();
            $saved->refresh();
            $this->assertEqualsWithDelta(2.2310005, (float) $saved->stand_meter, 0.0000001);
        }

        // 4. Verifikasi struktur Excel Export (.xlsx) persis template ELECTRICITY PUBLIC AREA
        $admin = User::where('role', 'admin')->first();
        $xlsRes = $this->actingAs($admin)->get(route('public-area.kwh-pa.excel', [
            'start_date' => '2026-12-01',
            'end_date'   => '2026-12-31',
        ]));
        $xlsRes->assertOk();
        $binary = $xlsRes->getContent();
        $this->assertStringStartsWith('PK', $binary);

        $tmpPath = tempnam(sys_get_temp_dir(), 'kpr_kwhpa_test_') . '.xlsx';
        file_put_contents($tmpPath, $binary);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpPath) === true);
        $contentTypes = $zip->getFromName('[Content_Types].xml');
        $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2 = $zip->getFromName('xl/worksheets/sheet2.xml');
        $styles = $zip->getFromName('xl/styles.xml');
        $sst = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        $parsed = app(ExcelReaderService::class)->parseXlsx($tmpPath);
        @unlink($tmpPath);

        $this->assertStringContainsString('openxmlformats-package.relationships+xml', $contentTypes);
        $this->assertStringContainsString('spreadsheetml.sharedStrings+xml', $contentTypes);
        $this->assertStringContainsString('ref="B3:B5"', $sheet1);
        $this->assertStringContainsString('ref="C3:M3"', $sheet1);
        $this->assertStringContainsString('ref="M4:M5"', $sheet1);
        $this->assertStringContainsString('FFFFFF00', $styles);
        $this->assertNotFalse($sheet2);

        $this->assertStringContainsString('ELECTRICITY PUBLIC AREA', $sst);
        $this->assertStringContainsString('DB. Lift Service/BRS', $sst);
        $this->assertStringContainsString('DB Lift Hyundai', $sst);
        $this->assertStringContainsString('DB Landing Hyundai', $sst);
        $this->assertStringContainsString('01 Desember 2026', $sst);
        $this->assertStringContainsString('31 Desember 2026', $sst);
        $this->assertNotEmpty($parsed);
    }
}
