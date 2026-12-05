<?php

namespace Tests\Feature;

use App\Models\PublicAreaTrafoReading;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicAreaTrafoTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;
    private User $spv;
    private User $teknisi;
    private User $engAdmin;
    private User $regularUser;
    private User $gm;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->superadmin = User::factory()->create([
            'role'      => 'superadmin',
            'is_active' => true,
        ]);
        $this->spv = User::factory()->create([
            'role'      => 'eng_spv',
            'is_active' => true,
        ]);
        $this->engAdmin = User::factory()->create([
            'role'      => 'eng_admin',
            'is_active' => true,
        ]);
        $this->teknisi = User::factory()->create([
            'role'      => 'teknisi',
            'is_active' => true,
        ]);
        $this->regularUser = User::factory()->create([
            'role'      => 'user',
            'is_active' => true,
        ]);
        $this->gm = User::factory()->create([
            'role'      => 'gm',
            'is_active' => true,
        ]);
    }

    private function createFakePng(string $name): UploadedFile
    {
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        return UploadedFile::fake()->createWithContent($name, base64_decode($base64));
    }

    public function test_teknisi_can_access_trafo_index_and_sees_sidebar_item()
    {
        $res = $this->actingAs($this->teknisi)->get(route('public-area.trafo.index'));
        $res->assertOk();
        $res->assertSee('Sub Menu: Trafo');
        $res->assertSee('Trafo A');
        $res->assertSee('Trafo B');
        $res->assertSee('Pendingin Ruangan');
        $res->assertSee('TRIP');
        $res->assertSee('ALARM');
        $res->assertSee('FAN ON');
        $res->assertSee('FAN OFF');
    }

    public function test_all_non_gm_roles_can_access_trafo()
    {
        $roles = [$this->superadmin, $this->spv, $this->engAdmin, $this->teknisi, $this->regularUser];

        foreach ($roles as $user) {
            $res = $this->actingAs($user)->get(route('public-area.trafo.index'));
            $res->assertOk();
        }
    }

    public function test_gm_cannot_access_trafo_and_sees_no_menu_link()
    {
        // 1. GM mengakses langsung rute Trafo -> 403 Forbidden
        $resIndex = $this->actingAs($this->gm)->get(route('public-area.trafo.index'));
        $resIndex->assertStatus(403);

        $resCreate = $this->actingAs($this->gm)->get(route('public-area.trafo.create'));
        $resCreate->assertStatus(403);

        // 2. Pada menu Hub Public Area, menu card Trafo tidak boleh terlihat untuk GM
        $resHub = $this->actingAs($this->gm)->get(route('public-area.index'));
        $resHub->assertOk();
        $resHub->assertDontSee('Buka Sub Menu Trafo');
    }

    public function test_teknisi_can_store_trafo_reading_with_all_parameters_and_photos()
    {
        $today = Carbon::today()->toDateString();
        $photoA = $this->createFakePng('tcu_trafo_a.png');
        $photoB = $this->createFakePng('tcu_trafo_b.png');
        $photoAc = $this->createFakePng('remote_ac.png');

        $payload = [
            'tanggal'            => $today,
            // Trafo A
            'trafo_a_suhu_ch1'   => 55.4,
            'trafo_a_suhu_ch2'   => 56.1,
            'trafo_a_suhu_ch3'   => 54.8,
            'trafo_a_status'     => 'Aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_a_foto_tcu'   => $photoA,
            'trafo_a_others'     => 'Lampu indikator normal, area trafo bersih',

            // Trafo B
            'trafo_b_suhu_ch1'   => 58.2,
            'trafo_b_suhu_ch2'   => 59.0,
            'trafo_b_suhu_ch3'   => 57.5,
            'trafo_b_status'     => 'Aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'trafo_b_foto_tcu'   => $photoB,
            'trafo_b_others'     => 'Kondisi trafo B normal',

            // AC
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 20.0,
            'ac_suhu_ruangan'    => 24.5,
            'ac_foto_remote'     => $photoAc,
            'ac_others'          => 'Hembusan AC dingin, filter bersih',

            'catatan'            => 'Pemeriksaan rutin berjalan lancar',
        ];

        $res = $this->actingAs($this->teknisi)->post(route('public-area.trafo.store'), $payload);
        $res->assertRedirect(route('public-area.trafo.index'));

        $record = PublicAreaTrafoReading::whereDate('tanggal', $today)->first();
        $this->assertNotNull($record);
        $this->assertEquals(55.4, $record->trafo_a_suhu_ch1);
        $this->assertEquals(59.0, $record->trafo_b_suhu_ch2);
        $this->assertEquals(59.0, $record->maxSuhuTrafoB());
        $this->assertEquals('Aktif', $record->trafo_a_status);
        $this->assertEquals('On', $record->ac_status);
        $this->assertEquals(2, $record->ac_unit_beroperasi);
        $this->assertEquals(24.5, $record->ac_suhu_ruangan);

        $this->assertNotNull($record->trafo_a_foto_tcu);
        $this->assertNotNull($record->trafo_b_foto_tcu);
        $this->assertNotNull($record->ac_foto_remote);

        Storage::disk('public')->assertExists($record->trafo_a_foto_tcu);
        Storage::disk('public')->assertExists($record->trafo_b_foto_tcu);
        Storage::disk('public')->assertExists($record->ac_foto_remote);

        // Input oleh teknisi hari ini memerlukan verifikasi
        $this->assertTrue($record->needsVerification());
    }

    public function test_offline_sync_via_json_response()
    {
        $today = Carbon::today()->toDateString();
        $payload = [
            'tanggal'            => $today,
            'trafo_a_suhu_ch1'   => 50.0,
            'trafo_a_suhu_ch2'   => 51.0,
            'trafo_a_suhu_ch3'   => 49.5,
            'trafo_a_status'     => 'Aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_a_foto_tcu'   => $this->createFakePng('a.png'),
            'trafo_b_suhu_ch1'   => 52.0,
            'trafo_b_suhu_ch2'   => 53.0,
            'trafo_b_suhu_ch3'   => 51.5,
            'trafo_b_status'     => 'Aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'trafo_b_foto_tcu'   => $this->createFakePng('b.png'),
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 21.0,
            'ac_suhu_ruangan'    => 25.0,
            'ac_foto_remote'     => $this->createFakePng('c.png'),
        ];

        $res = $this->actingAs($this->teknisi)->postJson(route('public-area.trafo.store'), $payload);
        $res->assertOk();
        $res->assertJsonFragment([
            'success' => true,
            'target'  => route('public-area.trafo.index'),
        ]);
    }

    public function test_temperature_threshold_calculation()
    {
        $trip = PublicAreaTrafoReading::calculateThreshold(136.5);
        $this->assertEquals('trip', $trip['level']);

        $alarm = PublicAreaTrafoReading::calculateThreshold(122.0);
        $this->assertEquals('alarm', $alarm['level']);

        $fanOn = PublicAreaTrafoReading::calculateThreshold(92.0);
        $this->assertEquals('fan_on', $fanOn['level']);

        $fanOff = PublicAreaTrafoReading::calculateThreshold(68.0);
        $this->assertEquals('fan_off', $fanOff['level']);

        $normal = PublicAreaTrafoReading::calculateThreshold(82.0);
        $this->assertEquals('normal', $normal['level']);
    }

    public function test_management_can_verify_and_delete_trafo()
    {
        $today = Carbon::today()->toDateString();
        $reading = PublicAreaTrafoReading::create([
            'tanggal'            => $today,
            'user_id'            => $this->teknisi->id,
            'trafo_a_suhu_ch1'   => 60.0,
            'trafo_a_suhu_ch2'   => 60.0,
            'trafo_a_suhu_ch3'   => 60.0,
            'trafo_a_status'     => 'Aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_b_suhu_ch1'   => 62.0,
            'trafo_b_suhu_ch2'   => 62.0,
            'trafo_b_suhu_ch3'   => 62.0,
            'trafo_b_status'     => 'Aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 20.0,
            'ac_suhu_ruangan'    => 24.0,
        ]);

        $this->assertTrue($reading->needsVerification());

        // SPV memverifikasi
        $resVerif = $this->actingAs($this->spv)->post(route('public-area.trafo.verify', $reading));
        $resVerif->assertRedirect();
        $reading->refresh();
        $this->assertTrue($reading->isVerified());
        $this->assertEquals($this->spv->id, $reading->verified_by);

        // Superadmin menghapus
        $resDel = $this->actingAs($this->superadmin)->delete(route('public-area.trafo.destroy', $reading));
        $resDel->assertRedirect(route('public-area.trafo.index'));
        $this->assertDatabaseMissing('public_area_trafo_readings', ['id' => $reading->id]);
    }

    public function test_management_can_export_excel_and_pdf()
    {
        $today = Carbon::today()->toDateString();
        PublicAreaTrafoReading::create([
            'tanggal'            => $today,
            'user_id'            => $this->teknisi->id,
            'trafo_a_suhu_ch1'   => 55.0,
            'trafo_a_suhu_ch2'   => 55.0,
            'trafo_a_suhu_ch3'   => 55.0,
            'trafo_a_status'     => 'Aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_b_suhu_ch1'   => 58.0,
            'trafo_b_suhu_ch2'   => 58.0,
            'trafo_b_suhu_ch3'   => 58.0,
            'trafo_b_status'     => 'Aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 20.0,
            'ac_suhu_ruangan'    => 24.0,
        ]);

        $resExcel = $this->actingAs($this->spv)->get(route('public-area.trafo.excel'));
        $resExcel->assertOk();
        $resExcel->assertHeader('content-type', 'application/vnd.ms-excel; charset=utf-8');

        $resPdf = $this->actingAs($this->spv)->get(route('public-area.trafo.pdf'));
        $resPdf->assertOk();
        $resPdf->assertSee('LOGSHEET REKAPITULASI TRAFO');
    }

    public function test_superadmin_can_access_and_store_manual_trafo_back_date()
    {
        $pastDate = Carbon::today()->subDays(5)->toDateString();

        $resForm = $this->actingAs($this->superadmin)->get(route('public-area.manual.trafo', ['tanggal' => $pastDate]));
        $resForm->assertOk();
        $resForm->assertSee('Input Manual Trafo (Back Date)');

        $payload = [
            'tanggal'            => $pastDate,
            'trafo_a_suhu_ch1'   => 52.0,
            'trafo_a_suhu_ch2'   => 53.0,
            'trafo_a_suhu_ch3'   => 51.0,
            'trafo_a_status'     => 'Aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_a_foto_tcu'   => $this->createFakePng('tcu_a.png'),
            'trafo_b_suhu_ch1'   => 54.0,
            'trafo_b_suhu_ch2'   => 55.0,
            'trafo_b_suhu_ch3'   => 53.0,
            'trafo_b_status'     => 'Aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'trafo_b_foto_tcu'   => $this->createFakePng('tcu_b.png'),
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 20.0,
            'ac_suhu_ruangan'    => 24.0,
            'ac_foto_remote'     => $this->createFakePng('remote.png'),
        ];

        $resStore = $this->actingAs($this->superadmin)->post(route('public-area.manual.trafo.store'), $payload);
        $resStore->assertRedirect(route('public-area.trafo.index'));

        $record = PublicAreaTrafoReading::whereDate('tanggal', $pastDate)->first();
        $this->assertNotNull($record);
        // Input manual back date oleh superadmin langsung terverifikasi otomatis
        $this->assertTrue($record->isVerified());
    }

    public function test_non_superadmin_cannot_access_manual_trafo_back_date()
    {
        $res = $this->actingAs($this->teknisi)->get(route('public-area.manual.trafo'));
        $res->assertStatus(403);
    }

    public function test_separated_trafo_a_and_trafo_b_charts_include_room_temperature()
    {
        $day1 = Carbon::today()->subDays(1);
        $day2 = Carbon::today();

        PublicAreaTrafoReading::create([
            'tanggal'            => $day1->toDateString(),
            'user_id'            => $this->teknisi->id,
            'trafo_a_suhu_ch1'   => 70.0,
            'trafo_a_suhu_ch2'   => 72.5,
            'trafo_a_suhu_ch3'   => 71.0,
            'trafo_a_status'     => 'Aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_b_suhu_ch1'   => 27.0,
            'trafo_b_suhu_ch2'   => 28.0,
            'trafo_b_suhu_ch3'   => 26.5,
            'trafo_b_status'     => 'Non aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 20.0,
            'ac_suhu_ruangan'    => 24.5,
        ]);

        PublicAreaTrafoReading::create([
            'tanggal'            => $day2->toDateString(),
            'user_id'            => $this->teknisi->id,
            'trafo_a_suhu_ch1'   => 18.5,
            'trafo_a_suhu_ch2'   => 19.0,
            'trafo_a_suhu_ch3'   => 18.0,
            'trafo_a_status'     => 'Non aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_b_suhu_ch1'   => 73.0,
            'trafo_b_suhu_ch2'   => 74.0,
            'trafo_b_suhu_ch3'   => 72.5,
            'trafo_b_status'     => 'Aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 20.0,
            'ac_suhu_ruangan'    => 25.0,
        ]);

        $params = [
            'start_date' => $day1->toDateString(),
            'end_date'   => $day2->toDateString(),
        ];

        $resIndex = $this->actingAs($this->teknisi)->get(route('public-area.trafo.index', $params));
        $resIndex->assertOk();
        $resIndex->assertSee('chart-trafo-a');
        $resIndex->assertSee('chart-trafo-b');
        $resIndex->assertDontSee('chart-trafo-temps');
        $resIndex->assertSee('Tren Suhu Trafo A');
        $resIndex->assertSee('Tren Suhu Trafo B');
        $resIndex->assertSee('Suhu Ruangan AC (°C)');
        $resIndex->assertViewHas('chartDetail', function ($detail) {
            return $detail['trafoA'] === [72.5, 19.0]
                && $detail['trafoB'] === [28.0, 74.0]
                && $detail['suhuRuang'] === [24.5, 25.0]
                && $detail['trafoACh2'] === [72.5, 19.0]
                && $detail['trafoBCh2'] === [28.0, 74.0];
        });

        $resPdf = $this->actingAs($this->spv)->get(route('public-area.trafo.pdf', $params));
        $resPdf->assertOk();
        $resPdf->assertSee('pdfTrafoAChart');
        $resPdf->assertSee('pdfTrafoBChart');
        $resPdf->assertSee('Tren Suhu Trafo A');
        $resPdf->assertSee('Tren Suhu Trafo B');
        $resPdf->assertSee('Suhu Ruang AC (°C)');
    }

    public function test_standardized_views_and_edit_permissions_work_across_all_non_gm_roles()
    {
        $today = Carbon::today();
        $reading = PublicAreaTrafoReading::create([
            'tanggal'            => $today->toDateString(),
            'user_id'            => $this->teknisi->id,
            'trafo_a_suhu_ch1'   => 70.5,
            'trafo_a_suhu_ch2'   => 72.5,
            'trafo_a_suhu_ch3'   => 71.2,
            'trafo_a_status'     => 'Aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_a_foto_tcu'   => 'trafo/tcu_a_existing.png',
            'trafo_b_suhu_ch1'   => 28.0,
            'trafo_b_suhu_ch2'   => 28.5,
            'trafo_b_suhu_ch3'   => 27.9,
            'trafo_b_status'     => 'Non aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'trafo_b_foto_tcu'   => 'trafo/tcu_b_existing.png',
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 20.5,
            'ac_suhu_ruangan'    => 24.5,
            'ac_foto_remote'     => 'trafo/ac_existing.png',
        ]);

        // Semua role non-GM melihat grafik terpisah, tabel desktop + kartu mobile/APK, dan paginasi standar
        foreach ([$this->superadmin, $this->spv, $this->engAdmin, $this->teknisi, $this->regularUser] as $user) {
            $res = $this->actingAs($user)->get(route('public-area.trafo.index'));
            $res->assertOk();
            $res->assertSee('chart-trafo-a');
            $res->assertSee('chart-trafo-b');
            $res->assertSee('trafo-desktop-table');
            $res->assertSee('trafo-mobile-cards');
            $res->assertSee('trafo-pagination-top');
        }

        // HANYA Super Admin yang dapat membuka Edit Data, melihat tombol Edit/Hapus, dan menyimpan pembaruan
        $superIndex = $this->actingAs($this->superadmin)->get(route('public-area.trafo.index'));
        $superIndex->assertOk();
        $superIndex->assertSee('Edit Data Hari Ini');
        $superIndex->assertSee(route('public-area.trafo.edit', $reading), false);
        $superIndex->assertSee(route('public-area.trafo.destroy', $reading), false);

        $superEdit = $this->actingAs($this->superadmin)->get(route('public-area.trafo.edit', $reading));
        $superEdit->assertOk();
        $superEdit->assertSee('value="72.5"', false);
        $superEdit->assertSee('value="24.5"', false);

        $updatePayload = [
            'tanggal'            => $today->toDateString(),
            'trafo_a_suhu_ch1'   => 70.5,
            'trafo_a_suhu_ch2'   => 73.0,
            'trafo_a_suhu_ch3'   => 71.2,
            'trafo_a_status'     => 'Aktif',
            'trafo_a_noise'      => 'Normal',
            'trafo_a_vrt_status' => 'Normal',
            'trafo_a_vrt_mode'   => 'Auto',
            'trafo_b_suhu_ch1'   => 28.0,
            'trafo_b_suhu_ch2'   => 28.5,
            'trafo_b_suhu_ch3'   => 27.9,
            'trafo_b_status'     => 'Non aktif',
            'trafo_b_noise'      => 'Normal',
            'trafo_b_vrt_status' => 'Normal',
            'trafo_b_vrt_mode'   => 'Auto',
            'ac_status'          => 'On',
            'ac_mode'            => 'Cool',
            'ac_unit_beroperasi' => 2,
            'ac_set_point_suhu'  => 20.5,
            'ac_suhu_ruangan'    => 24.5,
        ];
        $this->actingAs($this->superadmin)
            ->put(route('public-area.trafo.update', $reading), $updatePayload)
            ->assertRedirect(route('public-area.trafo.index'));
        $this->assertEquals(73.0, (float) $reading->fresh()->trafo_a_suhu_ch2);

        // Teknisi (meskipun pembuat data hari ini), Eng Admin, Eng SPV, dan User biasa TIDAK BOLEH edit/update/hapus
        foreach ([$this->teknisi, $this->engAdmin, $this->spv, $this->regularUser] as $nonEditor) {
            $idx = $this->actingAs($nonEditor)->get(route('public-area.trafo.index'));
            $idx->assertOk();
            $idx->assertDontSee('Edit Data Hari Ini');
            $idx->assertDontSee(route('public-area.trafo.edit', $reading), false);
            $idx->assertDontSee(route('public-area.trafo.destroy', $reading), false);

            $show = $this->actingAs($nonEditor)->get(route('public-area.trafo.show', $reading));
            $show->assertOk();
            $show->assertDontSee(route('public-area.trafo.edit', $reading), false);
            $show->assertDontSee(route('public-area.trafo.destroy', $reading), false);

            $this->actingAs($nonEditor)
                ->get(route('public-area.trafo.create', ['tanggal' => $today->toDateString()]))
                ->assertRedirect(route('public-area.trafo.show', $reading));

            $this->actingAs($nonEditor)
                ->get(route('public-area.trafo.edit', $reading))
                ->assertStatus(403);

            $this->actingAs($nonEditor)
                ->put(route('public-area.trafo.update', $reading), $updatePayload)
                ->assertStatus(403);

            $this->actingAs($nonEditor)
                ->delete(route('public-area.trafo.destroy', $reading))
                ->assertStatus(403);

            $this->actingAs($nonEditor)
                ->post(route('public-area.trafo.store'), ['tanggal' => $today->toDateString()])
                ->assertStatus(403);
        }
    }
}
