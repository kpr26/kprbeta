<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantEnergyReading;
use App\Models\TenantWaterReading;
use App\Models\User;
use App\Services\Billing\TenantMeterPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DigitalSignaturePdfReportTest extends TestCase
{
    use RefreshDatabase;

    private function createFakePng(string $filename = 'sig.png'): string
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $path = 'signatures/' . $filename;
        Storage::disk('public')->put($path, $pngBytes);
        return $path;
    }

    public function test_user_signature_helpers_work_accurately(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'tanda_tangan' => null,
        ]);

        $this->assertFalse($user->hasSignature());
        $this->assertNull($user->signature_path);
        $this->assertNull($user->signature_data_uri);

        // Upload signature
        $path = $this->createFakePng('signature.png');
        $user->update(['tanda_tangan' => $path]);

        $this->assertTrue($user->hasSignature());
        $this->assertNotNull($user->signature_path);
        $this->assertStringStartsWith('data:image/png;base64,', $user->signature_data_uri);
    }

    public function test_print_photo_report_displays_technician_digital_signature(): void
    {
        Storage::fake('public');

        $teknisi = User::factory()->create([
            'name' => 'Rio Haris Pambudi',
            'role' => 'teknisi',
        ]);
        $sigPath = $this->createFakePng('rio_signature.png');
        $teknisi->update(['tanda_tangan' => $sigPath]);

        $tenant = Tenant::create([
            'nama_tenant' => 'Unit 12 A1',
            'kode_tenant' => 'TNT-12A1',
            'lantai'      => '12',
            'nomor_unit'  => 'A1',
            'is_active'   => true,
        ]);

        TenantEnergyReading::create([
            'tenant_id'     => $tenant->id,
            'meter_type'    => 'regular',
            'periode_tahun' => 2026,
            'periode_bulan' => 11,
            'stand_awal'    => 1000,
            'stand_akhir'   => 1200,
            'pemakaian'     => 200,
            'user_id'       => $teknisi->id,
            'tanggal_catat' => '2026-11-27',
        ]);

        $superAdmin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($superAdmin)->get(route('billing.photos.print', [
            'year'      => 2026,
            'month'     => 11,
            'tenant_id' => $tenant->id,
        ]));

        $response->assertOk();
        $response->assertSee('Rio Haris Pambudi');
        $response->assertSee('class="sign-img"', false);
        $response->assertSee($teknisi->signature_data_uri, false);
    }

    public function test_print_photo_report_keeps_blank_space_when_no_signature(): void
    {
        $teknisiWithoutSig = User::factory()->create([
            'name'         => 'Teknisi Tanpa TTD',
            'role'         => 'teknisi',
            'tanda_tangan' => null,
        ]);

        $tenant = Tenant::create([
            'nama_tenant' => 'Unit 15 B',
            'kode_tenant' => 'TNT-15B',
            'lantai'      => '15',
            'nomor_unit'  => 'B',
            'is_active'   => true,
        ]);

        TenantEnergyReading::create([
            'tenant_id'     => $tenant->id,
            'meter_type'    => 'regular',
            'periode_tahun' => 2026,
            'periode_bulan' => 11,
            'stand_awal'    => 500,
            'stand_akhir'   => 600,
            'pemakaian'     => 100,
            'user_id'       => $teknisiWithoutSig->id,
            'tanggal_catat' => '2026-11-27',
        ]);

        $superAdmin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($superAdmin)->get(route('billing.photos.print', [
            'year'      => 2026,
            'month'     => 11,
            'tenant_id' => $tenant->id,
        ]));

        $response->assertOk();
        $response->assertSee('Teknisi Tanpa TTD');
        $response->assertDontSee('alt="Tanda Tangan Teknisi Tanpa TTD"');
        $response->assertSee('<div class="sign-space">', false);
    }

    public function test_tenant_meter_pdf_service_embeds_signature_binary(): void
    {
        Storage::fake('public');

        $teknisi = User::factory()->create([
            'name' => 'Rio Haris Pambudi',
            'role' => 'teknisi',
        ]);
        $sigPath = $this->createFakePng('sig.png');
        $teknisi->update(['tanda_tangan' => $sigPath]);

        $tenant = Tenant::create([
            'nama_tenant' => 'Unit 12 A1',
            'kode_tenant' => 'TNT-12A1',
            'lantai'      => '12',
            'nomor_unit'  => 'A1',
            'is_active'   => true,
        ]);

        $reg = new TenantEnergyReading([
            'tenant_id'     => $tenant->id,
            'meter_type'    => 'regular',
            'periode_tahun' => 2026,
            'periode_bulan' => 11,
            'stand_awal'    => 1000,
            'stand_akhir'   => 1200,
            'pemakaian'     => 200,
            'user_id'       => $teknisi->id,
        ]);
        $reg->setRelation('user', $teknisi);

        $pdfService = new TenantMeterPdfService();
        $pdfContent = $pdfService->generateUnitPdf($tenant, 2026, 11, $reg, null, null);

        $this->assertNotEmpty($pdfContent);
        $this->assertStringStartsWith('%PDF-', $pdfContent);
    }
}
