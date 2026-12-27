<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmSale;
use App\Models\CRM\CrmTeamMember;
use App\Models\CRM\CrmUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class CrmSaleExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackVisitor::class);
        $this->travelTo(now()->setDate(2026, 12, 5)->setTime(12, 0));
    }

    public function test_exports_include_tenant_orders_and_all_order_columns(): void
    {
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create(['name' => 'Sales employee']);
        $otherOwner = CrmUser::factory()->create();
        $specialist = CrmTeamMember::query()->create(['crm_user_id' => $owner->id, 'name' => 'Execution specialist']);
        $sale = CrmSale::query()->create([
            'crm_user_id' => $employee->id, 'customer_name' => 'عميل الطلب', 'phone' => '01000123456',
            'request_text' => str_repeat('تفاصيل الطلب كاملة ', 10), 'price' => '150.25',
            'team_member_id' => $specialist->id, 'appointment_at' => '2026-12-10 12:30:00',
        ]);
        CrmSale::query()->create(['crm_user_id' => $owner->id, 'customer_name' => 'Owner order']);
        CrmSale::query()->create(['crm_user_id' => $otherOwner->id, 'customer_name' => 'Private order']);

        $response = $this->actingAs($employee, 'crm')->get(route('crm.crm_sales.export', ['timezone' => 'Africa/Cairo']))
            ->assertOk()->assertDownload('sales-orders-2026-12-05-120000.xlsx')
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $book = $this->workbook($response);
        try {
            $sheet = $book->getActiveSheet();
            $this->assertSame(3, $sheet->getHighestRow());
            $this->assertSame('I', $sheet->getHighestColumn());
            $this->assertSame(__('crm_sales_fields.assignee'), $sheet->getCell('F1')->getValue());
            $this->assertSame(__('crm_sales_fields.appointment_at').' (Africa/Cairo)', $sheet->getCell('G1')->getValue());
            $this->assertSame($sale->id, $sheet->getCell('A3')->getValue());
            $this->assertSame('عميل الطلب', $sheet->getCell('B3')->getValue());
            $this->assertSame('01000123456', $sheet->getCell('C3')->getValue());
            $this->assertSame(150.25, $sheet->getCell('D3')->getValue());
            $this->assertSame($sale->request_text, $sheet->getCell('E3')->getValue());
            $this->assertSame('Execution specialist', $sheet->getCell('F3')->getValue());
            $this->assertSame('2026-12-10 14:30', $sheet->getCell('G3')->getValue());
            $this->assertSame('Sales employee', $sheet->getCell('H3')->getValue());
            $this->assertSame('2026-12-05 14:00', $sheet->getCell('I3')->getValue());
            $this->assertStringNotContainsString('Private order', json_encode($sheet->toArray(), JSON_UNESCAPED_UNICODE));
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_exports_use_the_selected_creator_and_creation_date_filters(): void
    {
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create();
        CrmSale::query()->create(['crm_user_id' => $owner->id, 'customer_name' => 'Different creator']);
        $sale = CrmSale::query()->create(['crm_user_id' => $employee->id, 'customer_name' => 'Selected order']);
        $oldSale = CrmSale::query()->create(['crm_user_id' => $employee->id, 'customer_name' => 'Old order']);
        $oldSale->forceFill(['created_at' => '2026-11-01 12:00:00'])->save();

        $response = $this->actingAs($owner, 'crm')->get(route('crm.crm_sales.export', [
            'crm_user_id' => $employee->id, 'date_from' => '2026-12-01', 'date_to' => '2026-12-05',
        ]))->assertOk();
        $book = $this->workbook($response);
        try {
            $this->assertSame(2, $book->getActiveSheet()->getHighestRow());
            $this->assertSame($sale->id, $book->getActiveSheet()->getCell('A2')->getValue());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_selecting_a_foreign_tenant_creator_never_exports_their_orders(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $otherOwner = CrmUser::factory()->create();
        CrmSale::query()->create(['crm_user_id' => $otherOwner->id, 'customer_name' => 'Private customer']);

        $response = $this->actingAs($owner, 'crm')->get(route('crm.crm_sales.export', ['crm_user_id' => $otherOwner->id]))->assertOk();
        $book = $this->workbook($response);
        try {
            $this->assertSame(1, $book->getActiveSheet()->getHighestRow());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_unassigned_orders_and_null_appointments_export_as_empty_cells(): void
    {
        $owner = CrmUser::factory()->create();
        CrmSale::query()->create(['crm_user_id' => $owner->id, 'price' => 0]);

        $response = $this->actingAs($owner, 'crm')->get(route('crm.crm_sales.export'))->assertOk();
        $book = $this->workbook($response);
        try {
            $sheet = $book->getActiveSheet();
            $this->assertSame(0.0, $sheet->getCell('D2')->getValue());
            $this->assertSame('', (string) $sheet->getCell('F2')->getValue());
            $this->assertSame('', (string) $sheet->getCell('G2')->getValue());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_spreadsheet_text_preserves_phone_numbers_and_does_not_become_formulas(): void
    {
        $owner = CrmUser::factory()->create(['name' => '=1+1']);
        CrmSale::query()->create([
            'crm_user_id' => $owner->id, 'customer_name' => '=1+1',
            'phone' => '+201000123456', 'request_text' => '@SUM(1,2)',
        ]);

        $response = $this->actingAs($owner, 'crm')->get(route('crm.crm_sales.export'))->assertOk();
        $book = $this->workbook($response);
        try {
            $sheet = $book->getActiveSheet();
            $this->assertSame('=1+1', $sheet->getCell('B2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
            $this->assertSame('+201000123456', $sheet->getCell('C2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E2')->getDataType());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('H2')->getDataType());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_export_includes_all_orders_across_database_chunks(): void
    {
        $owner = CrmUser::factory()->create();
        CrmSale::query()->insert(array_map(fn (int $number): array => [
            'crm_user_id' => $owner->id, 'customer_name' => 'Order '.$number,
            'created_at' => '2026-12-05 12:00:00', 'updated_at' => '2026-12-05 12:00:00',
        ], range(1, 501)));

        $response = $this->actingAs($owner, 'crm')->get(route('crm.crm_sales.export'))->assertOk();
        $book = $this->workbook($response);
        try {
            $sheet = $book->getActiveSheet();
            $this->assertSame(502, $sheet->getHighestRow());
            $this->assertSame('Order 501', $sheet->getCell('B2')->getValue());
            $this->assertSame('Order 1', $sheet->getCell('B502')->getValue());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_export_requires_authentication_and_sales_access(): void
    {
        $this->get(route('crm.crm_sales.export'))->assertRedirect(route('crm.login'));
        $user = CrmUser::factory()->create(['permissions' => []]);

        $this->actingAs($user, 'crm')->getJson(route('crm.crm_sales.export'))->assertForbidden();
    }

    public function test_read_only_sales_users_can_export_and_see_the_export_button(): void
    {
        $user = CrmUser::factory()->create(['permissions' => ['crm_sales']]);

        $this->actingAs($user, 'crm')->get(route('crm.crm_sales.index'))
            ->assertSee('id="crm-sales-export"', false)->assertSee(__('crm_sales_fields.export'));
        $response = $this->get(route('crm.crm_sales.export'))->assertOk()->assertDownload();
        $book = $this->workbook($response);
        try {
            $this->assertSame(1, $book->getActiveSheet()->getHighestRow());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_invalid_export_filters_are_rejected_before_a_file_is_generated(): void
    {
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->getJson(route('crm.crm_sales.export', [
            'date_from' => 'invalid', 'timezone' => 'invalid-timezone', 'crm_user_id' => 'invalid',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['date_from', 'timezone', 'crm_user_id']);
    }

    public function test_exports_use_the_selected_execution_owner_filter(): void
    {
        $owner = CrmUser::factory()->create();
        $specialist = CrmTeamMember::query()->create(['crm_user_id' => $owner->id, 'name' => 'Execution specialist']);
        $otherSpecialist = CrmTeamMember::query()->create(['crm_user_id' => $owner->id, 'name' => 'Other specialist']);
        $selected = CrmSale::query()->create([
            'crm_user_id' => $owner->id, 'customer_name' => 'Owned order', 'team_member_id' => $specialist->id,
        ]);
        CrmSale::query()->create([
            'crm_user_id' => $owner->id, 'customer_name' => 'Other order', 'team_member_id' => $otherSpecialist->id,
        ]);
        CrmSale::query()->create(['crm_user_id' => $owner->id, 'customer_name' => 'Unowned order']);

        $response = $this->actingAs($owner, 'crm')
            ->get(route('crm.crm_sales.export', ['team_member_id' => $specialist->id]))->assertOk();
        $book = $this->workbook($response);
        try {
            $sheet = $book->getActiveSheet();
            $this->assertSame(2, $sheet->getHighestRow());
            $this->assertSame($selected->id, $sheet->getCell('A2')->getValue());
            $this->assertSame('Owned order', $sheet->getCell('B2')->getValue());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_index_filters_orders_by_execution_owner_and_by_missing_owner(): void
    {
        $owner = CrmUser::factory()->create();
        $specialist = CrmTeamMember::query()->create(['crm_user_id' => $owner->id, 'name' => 'Execution specialist']);
        $owned = CrmSale::query()->create([
            'crm_user_id' => $owner->id, 'customer_name' => 'Owned order', 'team_member_id' => $specialist->id,
        ]);
        $unowned = CrmSale::query()->create(['crm_user_id' => $owner->id, 'customer_name' => 'Unowned order']);

        $this->actingAs($owner, 'crm')->getJson(route('crm.crm_sales.index', ['team_member_id' => $specialist->id]))
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $owned->id);
        $this->actingAs($owner, 'crm')->getJson(route('crm.crm_sales.index', ['team_member_id' => 0]))
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $unowned->id);
        $this->actingAs($owner, 'crm')->getJson(route('crm.crm_sales.index'))
            ->assertOk()->assertJsonCount(2, 'data.items');
    }

    private function workbook(TestResponse $response): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'sanad-sales-export-');
        try {
            file_put_contents($path, $response->streamedContent());

            return IOFactory::load($path);
        } finally {
            unlink($path);
        }
    }
}
