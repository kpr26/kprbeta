<?php

namespace Tests\Feature;

use App\Models\PublicAreaLvsbReading;
use App\Models\PublicAreaMeterReading;
use App\Models\PublicAreaMvsbReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicAreaEditTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;
    private User $admin;
    private User $teknisi;
    private User $spv;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->superadmin = User::factory()->create([
            'role'      => 'superadmin',
            'is_active' => true,
        ]);
        $this->admin = User::factory()->create([
            'role'      => 'admin',
            'is_active' => true,
        ]);
        $this->teknisi = User::factory()->create([
            'role'      => 'teknisi',
            'is_active' => true,
        ]);
        $this->spv = User::factory()->create([
            'role'      => 'eng_spv',
            'is_active' => true,
        ]);
    }

    public function test_superadmin_can_view_edit_water_meter_page(): void
    {
        $reading = PublicAreaMeterReading::create([
            'tanggal'     => '2026-11-10',
            'category'    => 'water',
            'meter_key'   => 'cooling_tower',
            'meter_name'  => 'Cooling Tower 12A',
            'unit'        => 'm³',
            'stand_meter' => 125.5,
            'user_id'     => $this->teknisi->id,
        ]);

        $res = $this->actingAs($this->superadmin)->get(route('public-area.water.edit', $reading));
        $res->assertOk();
        $res->assertSee('Edit Pencatatan Cooling Tower 12A');
        $res->assertSee('125.5');
        $res->assertSee('Simpan Perubahan');
    }

    public function test_non_superadmin_cannot_access_or_update_edit_water_meter(): void
    {
        $reading = PublicAreaMeterReading::create([
            'tanggal'     => '2026-11-10',
            'category'    => 'water',
            'meter_key'   => 'cooling_tower',
            'meter_name'  => 'Cooling Tower 12A',
            'unit'        => 'm³',
            'stand_meter' => 125.5,
            'user_id'     => $this->teknisi->id,
        ]);

        $this->actingAs($this->teknisi)->get(route('public-area.water.edit', $reading))->assertStatus(403);
        $this->actingAs($this->spv)->get(route('public-area.water.edit', $reading))->assertStatus(403);

        $this->actingAs($this->teknisi)->put(route('public-area.water.update', $reading), [
            'tanggal'     => '2026-11-10',
            'stand_meter' => 150.0,
        ])->assertStatus(403);
    }

    public function test_superadmin_can_update_water_meter_and_replace_photo(): void
    {
        $oldPhoto = UploadedFile::fake()->create('old_water.jpg', 100, 'image/jpeg')->store('public_area/water', 'public');
        Storage::disk('public')->assertExists($oldPhoto);

        $reading = PublicAreaMeterReading::create([
            'tanggal'     => '2026-11-10',
            'category'    => 'water',
            'meter_key'   => 'pantry',
            'meter_name'  => 'Pantry Office',
            'unit'        => 'm³',
            'stand_meter' => 50.0,
            'foto'        => $oldPhoto,
            'user_id'     => $this->teknisi->id,
        ]);

        $newPhoto = UploadedFile::fake()->create('new_water.jpg', 150, 'image/jpeg');

        $res = $this->actingAs($this->admin)->put(route('public-area.water.update', $reading), [
            'tanggal'     => '2026-11-11',
            'stand_meter' => 58.75,
            'foto'        => $newPhoto,
            'catatan'     => 'Koreksi pembacaan meteran oleh Super Admin',
        ]);

        $res->assertRedirect(route('public-area.show', $reading));
        $res->assertSessionHas('success');

        $reading->refresh();
        $this->assertEquals('2026-11-11', $reading->tanggal->toDateString());
        $this->assertEquals(58.75, $reading->stand_meter);
        $this->assertEquals('Koreksi pembacaan meteran oleh Super Admin', $reading->catatan);

        // Old photo deleted, new photo exists
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($reading->foto);
    }

    public function test_superadmin_can_view_edit_lvsb_page(): void
    {
        $reading = PublicAreaLvsbReading::create([
            'tanggal'  => '2026-11-10',
            'user_id'  => $this->teknisi->id,
            'readings' => [
                'incoming_trafo' => [
                    'voltage_3p' => 385.0,
                    'current'    => 450.0,
                ],
            ],
        ]);

        $res = $this->actingAs($this->superadmin)->get(route('public-area.lvsb.edit', $reading));
        $res->assertOk();
        $res->assertSee('Edit Logsheet LVSB');
        $res->assertSee('385');
        $res->assertSee('Simpan Perubahan LVSB');
    }

    public function test_non_superadmin_cannot_access_or_update_lvsb(): void
    {
        $reading = PublicAreaLvsbReading::create([
            'tanggal'  => '2026-11-10',
            'user_id'  => $this->teknisi->id,
            'readings' => ['incoming_trafo' => ['voltage_3p' => 385.0]],
        ]);

        $this->actingAs($this->teknisi)->get(route('public-area.lvsb.edit', $reading))->assertStatus(403);
        $this->actingAs($this->spv)->get(route('public-area.lvsb.edit', $reading))->assertStatus(403);

        $this->actingAs($this->teknisi)->put(route('public-area.lvsb.update', $reading), [
            'tanggal'  => '2026-11-10',
            'readings' => ['incoming_trafo' => ['voltage_3p' => 390.0]],
        ])->assertStatus(403);
    }

    public function test_superadmin_can_update_lvsb_and_replace_photos(): void
    {
        $oldPhotoMain = UploadedFile::fake()->create('old_main.jpg', 100, 'image/jpeg')->store('logsheet/lvsb', 'public');
        $oldPhotoGroup = UploadedFile::fake()->create('old_group.jpg', 100, 'image/jpeg')->store('logsheet/lvsb/incoming_trafo', 'public');

        $reading = PublicAreaLvsbReading::create([
            'tanggal'  => '2026-11-10',
            'user_id'  => $this->teknisi->id,
            'foto'     => $oldPhotoMain,
            'fotos'    => ['incoming_trafo' => $oldPhotoGroup],
            'readings' => [
                'incoming_trafo' => [
                    'voltage_3p' => 385.0,
                    'current'    => 450.0,
                ],
            ],
        ]);

        $newPhotoMain = UploadedFile::fake()->create('new_main.jpg', 150, 'image/jpeg');

        $res = $this->actingAs($this->superadmin)->put(route('public-area.lvsb.update', $reading), [
            'tanggal'  => '2026-11-10',
            'readings' => [
                'incoming_trafo' => [
                    'voltage_3p' => 392.5,
                    'current'    => 465.0,
                ],
            ],
            'foto'     => $newPhotoMain,
            'catatan'  => 'Update trafo voltage',
        ]);

        $res->assertRedirect(route('public-area.lvsb.show', $reading));
        $res->assertSessionHas('success');

        $reading->refresh();
        $this->assertEquals(392.5, $reading->val('incoming_trafo', 'voltage_3p'));
        $this->assertEquals(465.0, $reading->val('incoming_trafo', 'current'));
        $this->assertEquals('Update trafo voltage', $reading->catatan);

        Storage::disk('public')->assertMissing($oldPhotoMain);
        Storage::disk('public')->assertExists($reading->foto);
    }

    public function test_superadmin_can_view_edit_mvsb_page(): void
    {
        $reading = PublicAreaMvsbReading::create([
            'tanggal'      => '2026-11-10',
            'voltage_20kv' => 20100.0,
            'current'      => 32.5,
            'user_id'      => $this->teknisi->id,
        ]);

        $res = $this->actingAs($this->superadmin)->get(route('public-area.mvsb.edit', $reading));
        $res->assertOk();
        $res->assertSee('Edit Logsheet MVSB');
        $res->assertSee('20100');
        $res->assertSee('Simpan Perubahan MVSB');
    }

    public function test_non_superadmin_cannot_access_or_update_mvsb(): void
    {
        $reading = PublicAreaMvsbReading::create([
            'tanggal'      => '2026-11-10',
            'voltage_20kv' => 20100.0,
            'current'      => 32.5,
            'user_id'      => $this->teknisi->id,
        ]);

        $this->actingAs($this->teknisi)->get(route('public-area.mvsb.edit', $reading))->assertStatus(403);
        $this->actingAs($this->spv)->get(route('public-area.mvsb.edit', $reading))->assertStatus(403);

        $this->actingAs($this->teknisi)->put(route('public-area.mvsb.update', $reading), [
            'tanggal'      => '2026-11-10',
            'voltage_20kv' => 20200.0,
            'current'      => 34.0,
        ])->assertStatus(403);
    }

    public function test_superadmin_can_update_mvsb_and_replace_photo(): void
    {
        $oldPhoto = UploadedFile::fake()->create('old_mvsb.jpg', 100, 'image/jpeg')->store('logsheet/mvsb', 'public');

        $reading = PublicAreaMvsbReading::create([
            'tanggal'      => '2026-11-10',
            'voltage_20kv' => 20100.0,
            'current'      => 32.5,
            'foto'         => $oldPhoto,
            'user_id'      => $this->teknisi->id,
        ]);

        $newPhoto = UploadedFile::fake()->create('new_mvsb.jpg', 150, 'image/jpeg');

        $res = $this->actingAs($this->superadmin)->put(route('public-area.mvsb.update', $reading), [
            'tanggal'      => '2026-11-12',
            'voltage_20kv' => 20250.0,
            'current'      => 36.8,
            'foto'         => $newPhoto,
            'catatan'      => 'Koreksi tegangan PLN gardu MVSB',
        ]);

        $res->assertRedirect(route('public-area.mvsb.show', $reading));
        $res->assertSessionHas('success');

        $reading->refresh();
        $this->assertEquals('2026-11-12', $reading->tanggal->toDateString());
        $this->assertEquals(20250.0, $reading->voltage_20kv);
        $this->assertEquals(36.8, $reading->current);
        $this->assertEquals('Koreksi tegangan PLN gardu MVSB', $reading->catatan);

        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($reading->foto);
    }

    public function test_edit_buttons_are_visible_for_superadmin_and_hidden_for_others(): void
    {
        $water = PublicAreaMeterReading::create([
            'tanggal'     => '2026-11-10',
            'category'    => 'water',
            'meter_key'   => 'cooling_tower',
            'meter_name'  => 'Cooling Tower 12A',
            'unit'        => 'm³',
            'stand_meter' => 100.0,
            'user_id'     => $this->teknisi->id,
        ]);

        $lvsb = PublicAreaLvsbReading::create([
            'tanggal'  => '2026-11-10',
            'user_id'  => $this->teknisi->id,
            'readings' => ['incoming_trafo' => ['voltage_3p' => 380]],
        ]);

        $mvsb = PublicAreaMvsbReading::create([
            'tanggal'      => '2026-11-10',
            'voltage_20kv' => 20000,
            'current'      => 30,
            'user_id'      => $this->teknisi->id,
        ]);

        // Superadmin checks
        $this->actingAs($this->superadmin)->get(route('public-area.lvsb.show', $lvsb))->assertSee('Edit Logsheet');
        $this->actingAs($this->superadmin)->get(route('public-area.mvsb.show', $mvsb))->assertSee('Edit MVSB');
        $this->actingAs($this->superadmin)->get(route('public-area.show', $water))->assertSee('Edit Data');

        $this->actingAs($this->superadmin)->get(route('public-area.lvsb.index'))->assertSee('✎ Edit');
        $this->actingAs($this->superadmin)->get(route('public-area.mvsb.index'))->assertSee('✎ Edit');
        $this->actingAs($this->superadmin)->get(route('public-area.water.index'))->assertSee('✎ Edit');

        // Teknisi checks (should NOT see edit buttons)
        $this->actingAs($this->teknisi)->get(route('public-area.lvsb.show', $lvsb))->assertDontSee('Edit Logsheet');
        $this->actingAs($this->teknisi)->get(route('public-area.mvsb.show', $mvsb))->assertDontSee('Edit MVSB');
        $this->actingAs($this->teknisi)->get(route('public-area.show', $water))->assertDontSee('Edit Data');

        $this->actingAs($this->teknisi)->get(route('public-area.lvsb.index'))->assertDontSee('✎ Edit');
        $this->actingAs($this->teknisi)->get(route('public-area.mvsb.index'))->assertDontSee('✎ Edit');
        $this->actingAs($this->teknisi)->get(route('public-area.water.index'))->assertDontSee('✎ Edit');
    }
}
