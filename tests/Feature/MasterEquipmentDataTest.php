<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterEquipmentDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createFakePng(string $name): UploadedFile
    {
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        return UploadedFile::fake()->createWithContent($name, base64_decode($base64));
    }

    public function test_sidebar_renders_master_equipment_data_below_daily_log_with_all_twelve_subgroups(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);

        $res = $this->actingAs($spv)->get(route('dashboard'));
        $res->assertOk();

        $content = $res->getContent();
        $dailyPos = strpos($content, 'data-group="daily_log"');
        $equipPos = strpos($content, 'data-group="equipment"');

        $this->assertNotFalse($dailyPos);
        $this->assertNotFalse($equipPos);
        $this->assertGreaterThan($dailyPos, $equipPos, 'Master Equipment Data harus berada tepat di bawah Daily Log Book.');

        foreach ([
            'Mekanikal',
            'Electrical',
            'Electronic',
            'Plumbing',
            'Elevator',
            'Gondola',
            'Fan',
            'HVAC',
            'Fire Alarm',
            'BAS',
            'Utility Room',
            'Others',
        ] as $subGroup) {
            $res->assertSee($subGroup);
        }
    }

    public function test_teknisi_sees_master_equipment_menu_can_view_and_input_but_cannot_edit_delete_or_export(): void
    {
        $teknisi = User::factory()->create(['role' => 'teknisi']);
        $spv = User::factory()->create(['role' => 'eng_spv']);

        $existing = Equipment::create([
            'user_id'            => $spv->id,
            'updated_by'         => $spv->id,
            'kategori'           => 'elevator',
            'kode_equipment'     => 'EQ-ELV-001',
            'nama_equipment'     => 'Passenger Lift P1',
            'lokasi'             => 'Core Lobby A',
            'kondisi'            => 'Baik',
            'status_operasional' => 'Beroperasi',
        ]);

        // Teknisi dapat mengakses hub & kategori serta melihat sidebar
        $indexRes = $this->actingAs($teknisi)->get(route('equipment.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('data-group="equipment"', false);
        $indexRes->assertSee('Mode Teknisi (Lihat &amp; Input)', false);
        $indexRes->assertSee('EQ-ELV-001');
        $indexRes->assertSee('+ Input Equipment Baru');
        $indexRes->assertDontSee('Export Excel');
        $indexRes->assertDontSee(route('equipment.edit', $existing), false);

        // Teknisi dapat melihat detail digital equipment record
        $showRes = $this->actingAs($teknisi)->get(route('equipment.show', $existing));
        $showRes->assertOk();
        $showRes->assertSee('Passenger Lift P1');
        $showRes->assertDontSee('Edit Equipment');

        // Teknisi dapat membuka halaman create & menyimpan data equipment baru dengan foto & spesifikasi teknis
        $createRes = $this->actingAs($teknisi)->get(route('equipment.create', ['kategori' => 'hvac']));
        $createRes->assertOk();
        $createRes->assertSee('Informasi Role Teknisi');
        $createRes->assertSee('Template Klasifikasi Jenis Equipment');

        $storeRes = $this->actingAs($teknisi)->post(route('equipment.store'), [
            'kategori'              => 'hvac',
            'klasifikasi_equipment' => 'hvac_chiller',
            'auto_classify'         => '1',
            'nama_equipment'        => 'Chiller Centrifugal #1',
            'jumlah_unit'           => 1,
            'lokasi'                => 'Rooftop Gedung',
            'lantai'                => 'Roof',
            'ruangan'               => 'Ruang Chiller',
            'merk'                  => 'York',
            'model_tipe'            => 'YVWA-300',
            'nomor_seri'            => 'YK-998877',
            'kapasitas'             => '300 TR',
            'daya_listrik'          => '180 kW',
            'tegangan_frekuensi'    => '380V / 3 Phase / 50Hz',
            'kondisi'               => 'Baik',
            'status_operasional'    => 'Beroperasi',
            'tanggal_pm_berikutnya' => now()->addDays(10)->toDateString(),
            'spesifikasi_teknis'    => [
                'jenis_refrigerant' => 'R-134a',
                'suhu_kerja'        => 'Supply 7C / Return 12C',
            ],
            'foto_unit'             => $this->createFakePng('chiller.png'),
            'foto_nameplate'        => $this->createFakePng('chiller_np.png'),
        ]);

        $created = Equipment::where('nama_equipment', 'Chiller Centrifugal #1')->first();
        $this->assertNotNull($created);
        $this->assertEquals('hvac', $created->kategori);
        $this->assertEquals('hvac_chiller', $created->klasifikasi_equipment);
        $this->assertEquals('Chiller Plant System', $created->sub_sistem);
        $this->assertEquals('Bulanan', $created->jadwal_pm);
        $this->assertEquals('EQ-HVC-001', $created->kode_equipment);
        $this->assertEquals('R-134a', $created->spesifikasi_teknis['jenis_refrigerant'] ?? null);
        $this->assertNotNull($created->foto_unit);
        $this->assertNotNull($created->foto_nameplate);
        Storage::disk('public')->assertExists($created->foto_unit);
        Storage::disk('public')->assertExists($created->foto_nameplate);
        $storeRes->assertRedirect(route('equipment.show', $created));

        // Teknisi DILARANG mengedit, mengupdate, menghapus, atau ekspor (termasuk data yang ia input sendiri)
        $this->actingAs($teknisi)->get(route('equipment.edit', $created))->assertStatus(403);
        $this->actingAs($teknisi)->put(route('equipment.update', $created), [
            'kategori'           => 'hvac',
            'nama_equipment'     => 'Chiller Edited By Teknisi',
            'lokasi'             => 'Rooftop',
            'kondisi'            => 'Baik',
            'status_operasional' => 'Beroperasi',
        ])->assertStatus(403);
        $this->actingAs($teknisi)->delete(route('equipment.destroy', $created))->assertStatus(403);
        $this->actingAs($teknisi)->get(route('equipment.excel'))->assertStatus(403);
        $this->actingAs($teknisi)->get(route('equipment.pdf'))->assertStatus(403);

        $this->assertDatabaseHas('equipments', [
            'id'             => $created->id,
            'nama_equipment' => 'Chiller Centrifugal #1',
        ]);
    }

    public function test_classification_template_and_keywords_automatically_route_equipment_to_subgroup(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);

        // 1. User membuka form di kategori mekanikal, lalu memilih template AHU -> otomatis masuk HVAC (EQ-HVC-001)
        $this->actingAs($spv)->post(route('equipment.store'), [
            'kategori'              => 'mekanikal',
            'klasifikasi_equipment' => 'hvac_ahu',
            'auto_classify'         => '1',
            'nama_equipment'        => 'AHU Lantai 8 Sayap Barat',
            'lokasi'                => 'Ruang AHU Lt. 8',
            'kondisi'               => 'Baik',
            'status_operasional'    => 'Beroperasi',
            'spesifikasi_teknis'    => [
                'airflow_flowrate' => '12.000 CFM',
            ],
        ])->assertRedirect();

        $ahu = Equipment::where('nama_equipment', 'AHU Lantai 8 Sayap Barat')->first();
        $this->assertNotNull($ahu);
        $this->assertEquals('hvac', $ahu->kategori);
        $this->assertEquals('EQ-HVC-001', $ahu->kode_equipment);
        $this->assertEquals('AHU / Air Distribution', $ahu->sub_sistem);

        // 2. Pilih template MCFA -> otomatis masuk Fire Alarm (EQ-FAL-001)
        $this->actingAs($spv)->post(route('equipment.store'), [
            'kategori'              => 'electronic',
            'klasifikasi_equipment' => 'fa_mcfa',
            'auto_classify'         => '1',
            'nama_equipment'        => 'Panel MCFA Gedung Utama',
            'lokasi'                => 'FCC Lobby',
            'kondisi'               => 'Baik',
            'status_operasional'    => 'Beroperasi',
            'spesifikasi_teknis'    => [
                'tipe_sistem_fa'      => 'Full Addressable',
                'kapasitas_loop_zone' => '4 Loop (1000 Address)',
            ],
        ])->assertRedirect();

        $mcfa = Equipment::where('nama_equipment', 'Panel MCFA Gedung Utama')->first();
        $this->assertNotNull($mcfa);
        $this->assertEquals('fire-alarm', $mcfa->kategori);
        $this->assertEquals('EQ-FAL-001', $mcfa->kode_equipment);

        // 3. Tanpa memilih template (kategori=auto), keyword terpanjang "DDC Controller" pada "DDC Controller Chiller"
        // harus otomatis masuk ke BAS (EQ-BAS-001), bukan HVAC
        $this->actingAs($spv)->post(route('equipment.store'), [
            'kategori'           => 'auto',
            'auto_classify'      => '1',
            'nama_equipment'     => 'DDC Controller Chiller Plant Lt. Roof',
            'lokasi'             => 'Ruang Chiller Roof',
            'kondisi'            => 'Baik',
            'status_operasional' => 'Beroperasi',
            'spesifikasi_teknis' => [
                'protokol_komunikasi' => 'BACnet/IP',
            ],
        ])->assertRedirect();

        $ddc = Equipment::where('nama_equipment', 'DDC Controller Chiller Plant Lt. Roof')->first();
        $this->assertNotNull($ddc);
        $this->assertEquals('bas', $ddc->kategori);
        $this->assertEquals('bas_ddc', $ddc->klasifikasi_equipment);
        $this->assertEquals('EQ-BAS-001', $ddc->kode_equipment);

        // 4. Manual override (auto_classify = 0) menghormati sub-grup pilihan manual user
        $this->actingAs($spv)->post(route('equipment.store'), [
            'kategori'              => 'others',
            'klasifikasi_equipment' => 'hvac_fcu',
            'auto_classify'         => '0',
            'nama_equipment'        => 'Unit Spare FCU Gudang',
            'lokasi'                => 'Gudang Basement 2',
            'kondisi'               => 'Baik',
            'status_operasional'    => 'Standby',
        ])->assertRedirect();

        $manualOverride = Equipment::where('nama_equipment', 'Unit Spare FCU Gudang')->first();
        $this->assertNotNull($manualOverride);
        $this->assertEquals('others', $manualOverride->kategori);
        $this->assertEquals('EQ-OTH-001', $manualOverride->kode_equipment);
    }

    public function test_spv_and_above_roles_can_view_input_edit_delete_and_export_equipment(): void
    {
        $managerRoles = ['eng_spv', 'gm', 'admin', 'superadmin'];

        foreach ($managerRoles as $role) {
            $manager = User::factory()->create(['role' => $role]);

            $resCreate = $this->actingAs($manager)->post(route('equipment.store'), [
                'kategori'              => 'electrical',
                'klasifikasi_equipment' => 'elc_lvmdp',
                'auto_classify'         => '1',
                'nama_equipment'        => "Panel LVMDP {$role}",
                'lokasi'                => 'Basement 1',
                'kondisi'               => 'Baik',
                'status_operasional'    => 'Beroperasi',
                'spesifikasi_teknis'    => [
                    'kapasitas_arus' => '1600 A',
                ],
            ]);

            $item = Equipment::where('nama_equipment', "Panel LVMDP {$role}")->first();
            $this->assertNotNull($item);
            $resCreate->assertRedirect(route('equipment.show', $item));

            $this->actingAs($manager)->get(route('equipment.edit', $item))->assertOk();
            $resUpdate = $this->actingAs($manager)->put(route('equipment.update', $item), [
                'kategori'              => 'electrical',
                'klasifikasi_equipment' => 'elc_lvmdp',
                'kode_equipment'        => $item->kode_equipment,
                'nama_equipment'        => "Panel LVMDP Updated {$role}",
                'lokasi'                => 'Basement 1 Ruang Panel',
                'kondisi'               => 'Perlu Perhatian',
                'status_operasional'    => 'Standby',
                'spesifikasi_teknis'    => [
                    'kapasitas_arus' => '2000 A',
                ],
            ]);
            $resUpdate->assertRedirect(route('equipment.show', $item));

            $item->refresh();
            $this->assertEquals("Panel LVMDP Updated {$role}", $item->nama_equipment);
            $this->assertEquals('Perlu Perhatian', $item->kondisi);
            $this->assertEquals('2000 A', $item->spesifikasi_teknis['kapasitas_arus'] ?? null);
            $this->assertEquals($manager->id, $item->updated_by);

            $this->actingAs($manager)->get(route('equipment.excel', ['kategori' => 'electrical']))->assertOk();
            $this->actingAs($manager)->get(route('equipment.pdf', ['kategori' => 'electrical']))->assertOk();

            $resDelete = $this->actingAs($manager)->delete(route('equipment.destroy', $item));
            $resDelete->assertRedirect(route('equipment.category', 'electrical'));
            $this->assertDatabaseMissing('equipments', ['id' => $item->id]);
        }
    }

    public function test_roles_below_spv_other_than_teknisi_are_denied_access(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);
        $item = Equipment::create([
            'user_id'            => $spv->id,
            'kategori'           => 'plumbing',
            'kode_equipment'     => 'EQ-PLB-001',
            'nama_equipment'     => 'Booster Pump 1',
            'lokasi'             => 'Roof Pump Room',
            'kondisi'            => 'Baik',
            'status_operasional' => 'Beroperasi',
        ]);

        foreach (['user', 'eng_admin'] as $restrictedRole) {
            $u = User::factory()->create(['role' => $restrictedRole]);

            $dash = $this->actingAs($u)->get(route('dashboard'));
            $dash->assertOk();
            $dash->assertDontSee('data-group="equipment"', false);

            $this->actingAs($u)->get(route('equipment.index'))->assertStatus(403);
            $this->actingAs($u)->get(route('equipment.category', 'plumbing'))->assertStatus(403);
            $this->actingAs($u)->get(route('equipment.create'))->assertStatus(403);
            $this->actingAs($u)->post(route('equipment.store'), [])->assertStatus(403);
            $this->actingAs($u)->get(route('equipment.show', $item))->assertStatus(403);
            $this->actingAs($u)->get(route('equipment.edit', $item))->assertStatus(403);
            $this->actingAs($u)->delete(route('equipment.destroy', $item))->assertStatus(403);
        }
    }

    public function test_all_twelve_category_subgroups_and_aliases_work_and_filter_accurately(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);

        foreach (array_keys(Equipment::categories()) as $catKey) {
            Equipment::create([
                'user_id'            => $spv->id,
                'kategori'           => $catKey,
                'kode_equipment'     => Equipment::generateNextCode($catKey),
                'nama_equipment'     => 'Sample Asset ' . $catKey,
                'lokasi'             => 'Area ' . $catKey,
                'kondisi'            => 'Baik',
                'status_operasional' => 'Beroperasi',
            ]);
        }

        foreach (Equipment::categories() as $catKey => $meta) {
            $res = $this->actingAs($spv)->get(route('equipment.category', $catKey));
            $res->assertOk();
            $res->assertSee($meta['label']);
            $res->assertSee('Sample Asset ' . $catKey);

            if ($catKey !== 'fan') {
                $res->assertDontSee('Sample Asset fan');
            }
        }

        // Alias uttility-room, bms, mcfa harus teresolusi otomatis ke sub-grup kanonik
        $this->actingAs($spv)->get(route('equipment.category', 'uttility-room'))
            ->assertOk()
            ->assertSee('Sample Asset utility-room');

        $this->actingAs($spv)->get(route('equipment.category', 'bms'))
            ->assertOk()
            ->assertSee('Sample Asset bas');

        $this->actingAs($spv)->get(route('equipment.category', 'mcfa'))
            ->assertOk()
            ->assertSee('Sample Asset fire-alarm');
    }

    public function test_auto_code_generation_increments_cleanly_and_validates_duplicates(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);

        $this->actingAs($spv)->post(route('equipment.store'), [
            'kategori'           => 'gondola',
            'nama_equipment'     => 'Gondola BMU North',
            'lokasi'             => 'Rooftop North',
            'kondisi'            => 'Baik',
            'status_operasional' => 'Beroperasi',
        ])->assertRedirect();

        $this->actingAs($spv)->post(route('equipment.store'), [
            'kategori'           => 'gondola',
            'nama_equipment'     => 'Gondola BMU South',
            'lokasi'             => 'Rooftop South',
            'kondisi'            => 'Baik',
            'status_operasional' => 'Beroperasi',
        ])->assertRedirect();

        $this->assertDatabaseHas('equipments', ['kode_equipment' => 'EQ-GND-001']);
        $this->assertDatabaseHas('equipments', ['kode_equipment' => 'EQ-GND-002']);

        $dupRes = $this->actingAs($spv)->post(route('equipment.store'), [
            'kategori'           => 'gondola',
            'kode_equipment'     => 'eq-gnd-001',
            'nama_equipment'     => 'Gondola Duplikat',
            'lokasi'             => 'Rooftop East',
            'kondisi'            => 'Baik',
            'status_operasional' => 'Beroperasi',
        ]);
        $dupRes->assertSessionHasErrors('kode_equipment');
    }
}
