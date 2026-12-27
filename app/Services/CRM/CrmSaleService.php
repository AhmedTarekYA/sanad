<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmSale;
use App\Models\CRM\CrmUser;
use App\Repositories\CRM\CrmSaleRepository;
use App\Services\MainService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmSaleService extends MainService
{
    public function __construct(CrmSale $model, private CrmSaleRepository $repository, private CrmTeamMembersService $teamMembersService)
    {
        $this->model = $model;
    }

    public function listSales(int $tenantId, ?int $crmUserId = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $teamMemberId = null): Collection
    {
        return $this->repository->allForTenant($tenantId, $crmUserId, $dateFrom, $dateTo, $teamMemberId);
    }

    /** @param array{crm_user_id?: ?int|string, team_member_id?: ?int|string, date_from?: ?string, date_to?: ?string, timezone?: ?string} $filters */
    public function exportForUser(CrmUser $user, array $filters): StreamedResponse
    {
        abort_unless($user->canAccess('crm_sales'), 403);
        $timezone = $filters['timezone'] ?? config('app.timezone', 'UTC');

        return response()->streamDownload(function () use ($user, $filters, $timezone): void {
            $spreadsheet = new Spreadsheet;

            try {
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->setTitle(__('crm_sales_fields.export_sheet'));
                $sheet->setRightToLeft(app()->getLocale() === 'ar');
                $sheet->fromArray([[
                    '#', __('customer_name'), __('phone'), __('price'), __('request_text'),
                    __('crm_sales_fields.assignee'), __('crm_sales_fields.appointment_at').' ('.$timezone.')',
                    __('added_by'), __('created_at').' ('.$timezone.')',
                ]], null, 'A1');
                $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
                $sheet->getStyle('A1:I1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF203DF4');
                $sheet->freezePane('A2');
                foreach (['A' => 10, 'B' => 28, 'C' => 22, 'D' => 16, 'E' => 50, 'F' => 28, 'G' => 30, 'H' => 28, 'I' => 30] as $column => $width) {
                    $sheet->getColumnDimension($column)->setWidth($width);
                }

                $sales = $this->repository->exportForTenant(
                    $user->tenantId(),
                    ! empty($filters['crm_user_id']) ? (int) $filters['crm_user_id'] : null,
                    $filters['date_from'] ?? null,
                    $filters['date_to'] ?? null,
                    isset($filters['team_member_id']) ? (int) $filters['team_member_id'] : null,
                );
                $row = 2;
                foreach ($sales as $sale) {
                    $sheet->setCellValue('A'.$row, $sale->id);
                    foreach ([
                        'B' => $sale->customer_name,
                        'C' => $sale->phone,
                        'E' => $sale->request_text,
                        'F' => $sale->teamMember?->name,
                        'G' => $sale->appointment_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i'),
                        'H' => $sale->crmUser?->name,
                        'I' => $sale->created_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i'),
                    ] as $column => $value) {
                        $sheet->setCellValueExplicit($column.$row, (string) ($value ?? ''), DataType::TYPE_STRING);
                    }
                    if ($sale->price !== null) {
                        $sheet->setCellValueExplicit('D'.$row, (float) $sale->price, DataType::TYPE_NUMERIC);
                    }
                    $row++;
                }
                $lastRow = $row - 1;
                $sheet->getAutoFilter()->setRange('A1:I'.$lastRow);
                if ($lastRow >= 2) {
                    $sheet->getStyle('D2:D'.$lastRow)->getNumberFormat()->setFormatCode('0.00');
                    $sheet->getStyle('E2:E'.$lastRow)->getAlignment()->setWrapText(true);
                }
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'sales-orders-'.now()->format('Y-m-d-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function findForTenant(int $tenantId, int $id): CrmSale
    {
        return $this->repository->findForTenant($tenantId, $id);
    }

    public function findLatestUpcomingForPhone(int $tenantId, string $phone): ?CrmSale
    {
        return $this->repository->findLatestUpcomingForPhone($tenantId, $phone);
    }

    /** @param array<string, mixed> $data */
    public function storeForUser(int $crmUserId, int $tenantId, array $data): CrmSale
    {
        $this->assertAppointmentMatchesSchedule($tenantId, $data);
        $data = $this->normalize($data);
        $data['crm_user_id'] = $crmUserId;

        return $this->repository->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateForTenant(int $tenantId, int $id, array $data): CrmSale
    {
        $sale = $this->findForTenant($tenantId, $id);
        $this->assertAppointmentMatchesSchedule($tenantId, $data, $sale);
        $data = $this->normalize($data);
        unset($data['crm_user_id']);

        return $this->repository->update($sale, $data);
    }

    /** @param array<string, mixed> $data */
    private function assertAppointmentMatchesSchedule(int $tenantId, array $data, ?CrmSale $sale = null): void
    {
        $memberId = array_key_exists('team_member_id', $data)
            ? ($data['team_member_id'] === null ? null : (int) $data['team_member_id'])
            : $sale?->team_member_id;
        $appointment = array_key_exists('appointment_at', $data) ? $data['appointment_at'] : $sale?->appointment_at;

        if ($sale !== null) {
            $assigneeChanged = array_key_exists('team_member_id', $data) && $memberId !== $sale->team_member_id;
            $appointmentChanged = array_key_exists('appointment_at', $data)
                && ($appointment ? Carbon::parse($appointment)->timestamp : null) !== $sale->appointment_at?->timestamp;

            if (! $assigneeChanged && ! $appointmentChanged) {
                return;
            }
        }

        if (! $memberId || ! $appointment) {
            return;
        }

        $timezone = $data['timezone'] ?? config('app.timezone', 'UTC');
        if (! $this->teamMembersService->hasAppointmentSlot($tenantId, $memberId, Carbon::parse($appointment)->utc(), $timezone)) {
            throw new HttpResponseException(jsonValid([
                'appointment_at' => [__('crm_sales_fields.appointment_unavailable')],
            ]));
        }
    }

    public function deleteForTenant(int $tenantId, int $id): void
    {
        $this->repository->delete($this->findForTenant($tenantId, $id));
    }

    /** @param array<string, mixed> $data */
    protected function normalize(array $data): array
    {
        unset($data['timezone']);
        $assignmentFields = array_intersect_key($data, array_flip(['team_member_id', 'appointment_at']));
        $data = $this->clearRequest($data);

        foreach (array_keys($assignmentFields) as $key) {
            $data[$key] = $data[$key] ?? null;
        }
        if (isset($data['appointment_at'])) {
            $data['appointment_at'] = Carbon::parse($data['appointment_at'])->utc();
        }

        foreach (['customer_name', 'phone', 'request_text', 'price'] as $key) {
            $data[$key] = $data[$key] ?? null;
        }

        return $data;
    }
}
