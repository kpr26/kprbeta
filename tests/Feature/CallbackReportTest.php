<?php

namespace Tests\Feature;

use App\Models\ElevatorCallback;
use App\Models\User;
use App\Services\ExcelReaderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CallbackReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createFakePng(string $name = 'evidence.png'): UploadedFile
    {
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        return UploadedFile::fake()->createWithContent($name, base64_decode($base64));
    }

    public function test_sidebar_renders_callback_report_above_daily_log_with_schindler_and_hyundai_for_all_roles(): void
    {
        foreach (['admin', 'eng_spv', 'teknisi', 'user', 'eng_admin', 'gm'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $res = $this->actingAs($user)->get(route('callback-report.index'));
            $res->assertOk();

            $content = $res->getContent();
            $cbPos = strpos($content, 'data-group="callback_report"');
            $dailyPos = strpos($content, 'data-group="daily_log"');

            $this->assertNotFalse($cbPos, "Sidebar callback_report harus tampil untuk role {$role}");
            $this->assertNotFalse($dailyPos, "Sidebar daily_log harus tampil untuk role {$role}");
            $this->assertLessThan($dailyPos, $cbPos, "Call Back Report harus tepat di atas Daily Log Book untuk role {$role}");

            $res->assertSee('Call Back Report');
            $res->assertSee('Summary Executive');
            $res->assertDontSee('Semua Call Back');
            $res->assertSee('title="Schindler"', false);
            $res->assertSee('title="Hyundai"', false);
            $res->assertSee('Schindler');
            $res->assertSee('Hyundai');

            if (in_array($role, ['admin', 'superadmin'], true)) {
                $res->assertSee(route('callback-report.manual'), false);
                $res->assertSee(route('callback-report.bulk'), false);
            } else {
                $res->assertDontSee(route('callback-report.manual'), false);
                $res->assertDontSee(route('callback-report.bulk'), false);
            }
        }
    }

    public function test_all_roles_can_view_and_export_callback_reports_while_viewer_roles_cannot_input_or_edit(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);
        $callback = ElevatorCallback::create([
            'user_id' => $spv->id,
            'updated_by' => $spv->id,
            'brand' => 'schindler',
            'category' => 'BREAKDOWNS',
            'no_ticket' => 'TCK-001',
            'date_of_breakdown' => '2026-11-11',
            'elevator_unit' => 'BRS',
            'description_of_malfunction' => 'Pintu tidak mau menutup di lantai 26',
            'indicator_at_panel' => 'Normal',
            'error_code' => null,
            'time_out_of_service' => '16:00',
            'time_of_return_to_service' => '17:30',
            'date_of_repair_completion' => '2026-11-11',
            'type_of_corrective_action' => 'Cleaning sensor pintu dan rail pintu',
            'pic_kpr' => 'Budi',
            'pic_bsl' => 'Pak Syamsudin',
        ]);

        foreach (['user', 'eng_admin', 'gm'] as $viewerRole) {
            $viewer = User::factory()->create(['role' => $viewerRole]);

            $this->actingAs($viewer)->get(route('callback-report.index'))->assertOk();
            $this->actingAs($viewer)->get(route('callback-report.brand', 'schindler'))->assertOk();
            $this->actingAs($viewer)->get(route('callback-report.brand', 'hyundai'))->assertOk();
            $this->actingAs($viewer)->get(route('callback-report.show', $callback))->assertOk();
            $this->actingAs($viewer)->get(route('callback-report.excel'))->assertOk();
            $this->actingAs($viewer)->get(route('callback-report.pdf'))->assertOk();

            $this->actingAs($viewer)->get(route('callback-report.create'))->assertForbidden();
            $this->actingAs($viewer)->post(route('callback-report.store'), [])->assertForbidden();
            $this->actingAs($viewer)->get(route('callback-report.edit', $callback))->assertForbidden();
            $this->actingAs($viewer)->put(route('callback-report.update', $callback), [])->assertForbidden();
            $this->actingAs($viewer)->delete(route('callback-report.destroy', $callback))->assertForbidden();
            $this->actingAs($viewer)->get(route('callback-report.manual'))->assertForbidden();
            $this->actingAs($viewer)->get(route('callback-report.bulk'))->assertForbidden();
            $this->actingAs($viewer)->get(route('callback-report.bulk.template'))->assertForbidden();
        }
    }

    public function test_teknisi_can_input_and_view_but_cannot_edit_delete_manual_or_bulk(): void
    {
        $teknisi = User::factory()->create(['role' => 'teknisi']);

        $this->actingAs($teknisi)->get(route('callback-report.create'))->assertOk();

        $today = now()->toDateString();
        $res = $this->actingAs($teknisi)->post(route('callback-report.store'), [
            'brand' => 'hyundai',
            'category' => 'INCONVENIENCES',
            'no_ticket' => 'HY-2026-01',
            'date_of_breakdown' => $today,
            'elevator_unit' => 'BRP 01',
            'description_of_malfunction' => 'Display lift lantai 33 error',
            'indicator_at_panel' => 'Normal',
            'error_code' => 'E41',
            'time_out_of_service' => '14:10',
            'time_of_return_to_service' => '14:25',
            'date_of_repair_completion' => $today,
            'type_of_corrective_action' => 'Penggantian modul display lantai 33',
            'pic_kpr' => 'Andi',
            'pic_bsl' => 'Panji',
            'picture_1' => $this->createFakePng('pic1.png'),
        ]);

        $res->assertRedirect();

        $created = ElevatorCallback::where('no_ticket', 'HY-2026-01')->first();
        $this->assertNotNull($created);
        $this->assertSame('hyundai', $created->brand);
        $this->assertSame('INCONVENIENCES', $created->category);
        $this->assertNotNull($created->picture_1);

        // Teknisi boleh view & export
        $this->actingAs($teknisi)->get(route('callback-report.show', $created))->assertOk();
        $this->actingAs($teknisi)->get(route('callback-report.excel'))->assertOk();
        $this->actingAs($teknisi)->get(route('callback-report.pdf'))->assertOk();

        // Teknisi TIDAK BOLEH edit, update, patch, delete, manual backdate, atau bulk excel
        $this->actingAs($teknisi)->get(route('callback-report.edit', $created))->assertForbidden();
        $this->actingAs($teknisi)->put(route('callback-report.update', $created), [
            'description_of_malfunction' => 'Changed by teknisi',
        ])->assertForbidden();
        $this->actingAs($teknisi)->patchJson(route('callback-report.patch', $created), [
            'description_of_malfunction' => 'Changed inline by teknisi',
        ])->assertForbidden();
        $this->actingAs($teknisi)->delete(route('callback-report.destroy', $created))->assertForbidden();
        $this->actingAs($teknisi)->get(route('callback-report.manual'))->assertForbidden();
        $this->actingAs($teknisi)->post(route('callback-report.manual.store'), [])->assertForbidden();
        $this->actingAs($teknisi)->get(route('callback-report.bulk'))->assertForbidden();
        $this->actingAs($teknisi)->post(route('callback-report.bulk.store'), [])->assertForbidden();
        $this->actingAs($teknisi)->get(route('callback-report.bulk.template'))->assertForbidden();
    }

    public function test_spv_can_edit_inline_and_form_and_delete_but_cannot_access_super_admin_manual_or_bulk(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);
        $callback = ElevatorCallback::create([
            'user_id' => $spv->id,
            'updated_by' => $spv->id,
            'brand' => 'schindler',
            'category' => 'BREAKDOWNS',
            'no_ticket' => '101',
            'date_of_breakdown' => '2026-11-14',
            'elevator_unit' => 'BRP - E',
            'description_of_malfunction' => 'Lift stuck di lantai 11',
            'indicator_at_panel' => 'Error MCR 707',
            'time_out_of_service' => '18:42',
            'time_of_return_to_service' => '19:59',
            'date_of_repair_completion' => '2026-11-14',
            'type_of_corrective_action' => 'Perbaikan mekanikal door exit car top',
            'pic_bsl' => 'Pak Udin',
        ]);

        // SPV dapat membuka form edit & melakukan inline JSON edit
        $this->actingAs($spv)->get(route('callback-report.edit', $callback))->assertOk();

        $jsonRes = $this->actingAs($spv)->putJson(route('callback-report.update', $callback), [
            'brand' => 'schindler',
            'category' => 'ENTRAPMENTS',
            'no_ticket' => '101-REV',
            'date_of_breakdown' => '2026-11-14',
            'elevator_unit' => 'BRP - E',
            'description_of_malfunction' => 'Lift stuck lantai 11 dengan penumpang dievakuasi',
            'indicator_at_panel' => 'Error MCR 707 SGRW failure',
            'error_code' => 'MCR707',
            'time_out_of_service' => '18:42',
            'time_of_return_to_service' => '19:59',
            'date_of_repair_completion' => '2026-11-14',
            'type_of_corrective_action' => 'Evakuasi aman dan reset switch door exit',
            'pic_kpr' => 'Dedi',
            'pic_bsl' => 'Pak Udin',
        ]);
        $jsonRes->assertOk()->assertJsonPath('success', true);

        $callback->refresh();
        $this->assertSame('ENTRAPMENTS', $callback->category);
        $this->assertSame('101-REV', $callback->no_ticket);
        $this->assertSame('BRP-E', $callback->elevator_unit);

        // SPV dilarang mengakses Manual Backdate 1/1 maupun Bulk Excel Super Admin
        $this->actingAs($spv)->get(route('callback-report.manual'))->assertForbidden();
        $this->actingAs($spv)->get(route('callback-report.bulk'))->assertForbidden();
        $this->actingAs($spv)->get(route('callback-report.bulk.template'))->assertForbidden();

        // SPV boleh delete
        $this->actingAs($spv)->delete(route('callback-report.destroy', $callback))->assertRedirect();
        $this->assertDatabaseMissing('elevator_callbacks', ['id' => $callback->id]);
    }

    public function test_super_admin_can_manual_backdate_download_template_and_bulk_import_excel(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // 1. Manual 1-per-1 backdate
        $this->actingAs($admin)->get(route('callback-report.manual'))->assertOk();
        $manualRes = $this->actingAs($admin)->post(route('callback-report.manual.store'), [
            'brand' => 'schindler',
            'category' => 'Internal Problem',
            'no_ticket' => 'MAN-099',
            'date_of_breakdown' => '2026-10-05',
            'elevator_unit' => 'BRS',
            'description_of_malfunction' => 'Lampu kabin berkedip saat start',
            'indicator_at_panel' => 'Normal',
            'time_out_of_service' => '09:00',
            'time_of_return_to_service' => '09:30',
            'date_of_repair_completion' => '2026-10-05',
            'type_of_corrective_action' => 'Penggantian driver lampu kabin LED',
            'pic_kpr' => 'Tim KPR',
            'pic_bsl' => 'Internal',
        ]);
        $manualRes->assertRedirect();

        $this->assertDatabaseHas('elevator_callbacks', [
            'no_ticket' => 'MAN-099',
            'category' => 'Internal Problem',
            'is_manual_backdate' => 1,
        ]);

        // 2. Bulk page & template download (.xlsx PK zip signature)
        $this->actingAs($admin)->get(route('callback-report.bulk'))->assertOk();
        $tplRes = $this->actingAs($admin)->get(route('callback-report.bulk.template', [
            'brand' => 'hyundai',
            'year'  => 2026,
            'month' => 11,
        ]));
        $tplRes->assertOk();
        $tplBinary = $tplRes->getContent();
        $this->assertStringStartsWith('PK', $tplBinary);

        // Pastikan OOXML template valid agar Microsoft Excel membuka file tanpa repair
        $tplVerifyPath = tempnam(sys_get_temp_dir(), 'kpr_tpl_chk_') . '.xlsx';
        file_put_contents($tplVerifyPath, $tplBinary);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tplVerifyPath) === true);
        $contentTypesXml = $zip->getFromName('[Content_Types].xml');
        $sstXml = $zip->getFromName('xl/sharedStrings.xml');
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tplVerifyPath);

        $this->assertStringContainsString('openxmlformats-package.relationships+xml', $contentTypesXml);
        $this->assertStringContainsString('spreadsheetml.sharedStrings+xml', $contentTypesXml);
        $this->assertStringNotContainsString('sharedStringItem+xml', $contentTypesXml);

        $sst = simplexml_load_string($sstXml);
        $sheet = simplexml_load_string($sheetXml);
        $this->assertNotFalse($sst);
        $this->assertNotFalse($sheet);
        $sheetSharedRefs = count($sheet->xpath('//*[local-name()="c" and @t="s"]') ?: []);
        $this->assertSame($sheetSharedRefs, (int) $sst['count']);
        $this->assertSame(count($sst->si), (int) $sst['uniqueCount']);
        $this->assertStringContainsString('CORRECTIVE MAINTENANCE LOG', $sstXml);
        $this->assertStringContainsString('BRP 01', $sstXml);
        $this->assertStringContainsString('PIC Hyundai', $sstXml);

        // 3. Bulk upload Excel generated via ExcelReaderService
        $xlsxBinary = app(ExcelReaderService::class)->generateCallbackTemplateXlsx('schindler', 2026, 11);
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'kpr_cb_test_') . '.xlsx';
        file_put_contents($tmpXlsx, $xlsxBinary);

        $uploadedXlsx = new UploadedFile(
            $tmpXlsx,
            'Template_Call_Back_Schindler_2026_11.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $bulkRes = $this->actingAs($admin)->post(route('callback-report.bulk.store'), [
            'brand'           => 'schindler',
            'default_year'    => 2026,
            'default_month'   => 11,
            'file'            => $uploadedXlsx,
            'skip_duplicates' => '1',
        ]);
        @unlink($tmpXlsx);
        $bulkRes->assertRedirect();
        $bulkRes->assertSessionHas('success');

        $this->assertGreaterThan(
            0,
            ElevatorCallback::where('brand', 'schindler')
                ->whereYear('date_of_breakdown', 2026)
                ->whereMonth('date_of_breakdown', 11)
                ->count()
        );
        // 4. Strict elevator unit validation & UI restriction per merk
        $schForm = $this->actingAs($admin)->get(route('callback-report.create', ['brand' => 'schindler']));
        $schForm->assertOk();
        foreach (['BRS', 'BRP-A', 'BRP-B', 'BRP-D', 'BRP-E', 'BRP-F'] as $unit) {
            $schForm->assertSee('value="' . $unit . '"', false);
        }
        $schForm->assertDontSee('name="division"', false);
        $schForm->assertDontSee('name="dept"', false);
        $schForm->assertDontSee('Menara BCA');
        foreach (['BRP - C', 'BRP-C', 'Service Lift', 'Parkir Lift', 'HLP - A', 'BRP 01'] as $removedUnit) {
            $schForm->assertDontSee('value="' . $removedUnit . '"', false);
        }

        $hyForm = $this->actingAs($admin)->get(route('callback-report.create', ['brand' => 'hyundai']));
        $hyForm->assertOk();
        foreach (['BRP 01', 'BRP 02', 'BRP 03'] as $unit) {
            $hyForm->assertSee('value="' . $unit . '"', false);
        }
        $hyForm->assertSee('>PIC Hyundai</label>', false);
        $hyForm->assertDontSee('PIC BSL / Vendor Hyundai');
        $hyForm->assertSee('type="time" id="time_out_of_service"', false);
        $hyForm->assertSee('type="time" id="time_of_return_to_service"', false);
        $hyForm->assertSee('setCbTimeNow(', false);
        $hyForm->assertSee('addCbReturnOffset(15)', false);
        foreach (['HLP - A', 'HLP - B', 'HLS - 1', 'HLS - 2', 'Service Lift Hyundai', 'BRS'] as $removedUnit) {
            $hyForm->assertDontSee('value="' . $removedUnit . '"', false);
        }

        $this->actingAs($admin)->post(route('callback-report.store'), [
            'brand' => 'schindler',
            'category' => 'BREAKDOWNS',
            'date_of_breakdown' => now()->toDateString(),
            'elevator_unit' => 'Service Lift',
            'description_of_malfunction' => 'Uji unit tidak valid',
        ])->assertSessionHasErrors('elevator_unit');

        $this->actingAs($admin)->post(route('callback-report.store'), [
            'brand' => 'hyundai',
            'category' => 'BREAKDOWNS',
            'date_of_breakdown' => now()->toDateString(),
            'elevator_unit' => 'HLP - A',
            'description_of_malfunction' => 'Uji unit hyundai tidak valid',
        ])->assertSessionHasErrors('elevator_unit');
    }

    public function test_excel_and_pdf_exports_render_corrective_maintenance_log_template_and_signatures(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);
        $pngPath = 'callback-reports/2026/11/test-evidence.png';
        Storage::disk('public')->put(
            $pngPath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );

        ElevatorCallback::create([
            'user_id' => $spv->id,
            'updated_by' => $spv->id,
            'brand' => 'schindler',
            'category' => 'BREAKDOWNS',
            'division' => 'Menara BCA',
            'dept' => 'E&M',
            'no_ticket' => 'TCK-11',
            'date_of_breakdown' => '2026-11-11',
            'elevator_unit' => 'BRS',
            'description_of_malfunction' => 'Pintu tidak mau menutup di lantai 26',
            'indicator_at_panel' => 'Normal',
            'error_code' => 'E01',
            'time_out_of_service' => '16:00',
            'time_of_return_to_service' => '17:30',
            'date_of_repair_completion' => '2026-11-11',
            'type_of_corrective_action' => 'Cleaning sensor pintu dan rail lantai 26',
            'pic_kpr' => 'Budi',
            'pic_bsl' => 'Pak Syamsudin',
            'picture_1' => $pngPath,
        ]);

        // Export Excel (.xls)
        $xlsRes = $this->actingAs($spv)->get(route('callback-report.excel', [
            'brand'   => 'schindler',
            'periode' => '2026-11',
        ]));
        $xlsRes->assertOk();
        $xlsRes->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=utf-8');
        foreach ([
            'CORRECTIVE MAINTENANCE LOG',
            'NOVEMBER 2026',
            'Division: Kempinski Private Residences',
            'Dept : E&M',
            'No. Ticket',
            'Date of Breakdown',
            'Description of Malfunction',
            'Indicator At Panel',
            'Error Code',
            'Time Out of Service',
            'Time of Return to Service',
            'Date of Repair Completion',
            'Type of Corrective Action',
            'PIC KPR',
            'PIC BSL',
            'Picture 1',
            'Picture 2',
            'Picture 3',
            'BREAKDOWNS',
            'INCONVENIENCES',
            'ENTRAPMENTS',
            'Internal Problem',
            'TCK-11',
            'Jakarta, 30 November 2026',
            'Prepared by,',
            'Spv Engineering',
            'Acknowledge by,',
            'Chief Engineering',
            'Asst. Manager Engineering',
        ] as $expectedText) {
            $xlsRes->assertSee($expectedText);
        }

        // Export PDF / Print view
        $pdfRes = $this->actingAs($spv)->get(route('callback-report.pdf', [
            'brand'   => 'schindler',
            'periode' => '2026-11',
        ]));
        $pdfRes->assertOk();
        foreach ([
            'CORRECTIVE MAINTENANCE LOG',
            'NOVEMBER 2026',
            'Division: Kempinski Private Residences',
            'Dept : E&M',
            '#C5E0B4',
            'BREAKDOWNS',
            'INCONVENIENCES',
            'ENTRAPMENTS',
            'Internal Problem',
            'data:image/png;base64,',
            'Jakarta, 30 November 2026',
            'Spv Engineering',
            'Chief Engineering',
            'Asst. Manager Engineering',
        ] as $expectedPdfText) {
            $pdfRes->assertSee($expectedPdfText);
        }
        // Pastikan ekspor Hyundai menampilkan kolom PIC Hyundai pada XLS & PDF
        ElevatorCallback::create([
            'user_id' => $spv->id,
            'updated_by' => $spv->id,
            'brand' => 'hyundai',
            'category' => 'BREAKDOWNS',
            'date_of_breakdown' => '2026-11-12',
            'elevator_unit' => 'BRP 01',
            'description_of_malfunction' => 'Sensor pintu Hyundai',
            'pic_bsl' => 'Teknisi Hyundai',
        ]);

        $hyXls = $this->actingAs($spv)->get(route('callback-report.excel', ['brand' => 'hyundai', 'periode' => '2026-11']));
        $hyXls->assertOk()->assertSee('PIC Hyundai')->assertDontSee('>PIC BSL<', false);

        $hyPdf = $this->actingAs($spv)->get(route('callback-report.pdf', ['brand' => 'hyundai', 'periode' => '2026-11']));
        $hyPdf->assertOk()->assertSee('PIC Hyundai')->assertDontSee('<th>PIC BSL</th>', false);
    }

    public function test_summary_executive_renders_charts_and_separate_tables_per_brand_and_unit(): void
    {
        $spv = User::factory()->create(['role' => 'eng_spv']);

        ElevatorCallback::create([
            'user_id' => $spv->id,
            'updated_by' => $spv->id,
            'brand' => 'schindler',
            'category' => 'BREAKDOWNS',
            'date_of_breakdown' => '2026-11-11',
            'elevator_unit' => 'BRS',
            'description_of_malfunction' => 'Sensor pintu error lantai 26',
            'time_out_of_service' => '16:00',
            'time_of_return_to_service' => '17:30',
            'date_of_repair_completion' => '2026-11-11',
        ]);

        ElevatorCallback::create([
            'user_id' => $spv->id,
            'updated_by' => $spv->id,
            'brand' => 'hyundai',
            'category' => 'INCONVENIENCES',
            'date_of_breakdown' => '2026-11-15',
            'elevator_unit' => 'BRP 01',
            'description_of_malfunction' => 'Display kabin berkedip',
            'time_out_of_service' => '10:00',
            'time_of_return_to_service' => '10:45',
            'date_of_repair_completion' => '2026-11-15',
        ]);

        $res = $this->actingAs($spv)->get(route('callback-report.index', ['periode' => '2026-11']));
        $res->assertOk();

        foreach ([
            'Summary Executive',
            'cbMonthlyTrendChart',
            'cbSchindlerUnitChart',
            'cbHyundaiUnitChart',
            'cbDowntimeRankingChart',
            'cbCategoryDoughnutChart',
            'id="table-schindler"',
            'id="table-hyundai"',
            'BRS', 'BRP-A', 'BRP-B', 'BRP-D', 'BRP-E', 'BRP-F',
            'BRP 01', 'BRP 02', 'BRP 03',
            '1j 30m',
            '45 mnt',
        ] as $expected) {
            $res->assertSee($expected, false);
        }
    }
}
