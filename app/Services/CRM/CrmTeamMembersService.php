<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmTeamMember;
use App\Repositories\CRM\CrmTeamMemberRepository;
use App\Repositories\CRM\CrmTeamScheduleRepository;
use App\Services\MainService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CrmTeamMembersService extends MainService
{
    public function __construct(
        CrmTeamMember $model,
        private CrmTeamMemberRepository $memberRepository,
        private CrmTeamScheduleRepository $scheduleRepository,
    ) {
        $this->model = $model;
        $this->fileFolder = 'crm/team/';
        $this->files = ['photo'];
    }

    public function listForUser(int $crmUserId): Collection
    {
        return $this->memberRepository->allForTenant($crmUserId);
    }

    public function findForUser(int $crmUserId, int $id): ?CrmTeamMember
    {
        return $this->memberRepository->findForTenant($crmUserId, $id);
    }

    public function storeForUser(int $crmUserId, array $data): CrmTeamMember
    {
        $data = $this->clearRequest($data);
        $data['crm_user_id'] = $crmUserId;

        return $this->memberRepository->create($data);
    }

    public function updateForUser(int $crmUserId, int $id, array $data): CrmTeamMember
    {
        $member = $this->findForUser($crmUserId, $id);
        abort_if($member === null, 404);

        $data = $this->clearRequest($data);
        unset($data['crm_user_id']);

        return $this->memberRepository->update($member, $data);
    }

    public function deleteForUser(int $crmUserId, int $id): bool
    {
        $member = $this->findForUser($crmUserId, $id);
        abort_if($member === null, 404);

        return $this->memberRepository->delete($member);
    }

    /**
     * @param  array<int, array{day_of_week: int, start_time?: string, end_time?: string, is_active: bool|int}>  $schedules
     */
    public function updateSchedule(int $crmUserId, int $memberId, array $schedules): CrmTeamMember
    {
        $member = $this->findForUser($crmUserId, $memberId);
        abort_if($member === null, 404);

        return DB::transaction(fn (): CrmTeamMember => $this->scheduleRepository->replaceForMember($member, $schedules));
    }

    /** @return array<int, array{value: string, label: string}> */
    public function appointmentSlotsForDate(int $tenantId, int $memberId, string $date, string $timezone): array
    {
        $member = $this->findForUser($tenantId, $memberId);
        abort_if($member === null, 404);

        $dayOfWeek = Carbon::parse($date, $timezone)->dayOfWeek;
        $schedule = $member->schedules->first(fn ($schedule): bool => $schedule->is_active && $schedule->day_of_week === $dayOfWeek);
        if ($schedule === null) {
            return [];
        }

        $slot = Carbon::parse($date.' '.$schedule->start_time, $timezone);
        $end = Carbon::parse($date.' '.$schedule->end_time, $timezone);
        $slots = [];

        while ($slot->copy()->addMinutes($member->session_duration)->lte($end)) {
            $slots[] = [
                'value' => $slot->copy()->utc()->toIso8601String(),
                'label' => $slot->format('H:i'),
            ];
            $slot->addMinutes($member->session_duration);
        }

        return $slots;
    }

    public function hasAppointmentSlot(int $tenantId, int $memberId, Carbon $appointment, string $timezone): bool
    {
        $member = $this->findForUser($tenantId, $memberId);
        if ($member === null) {
            return false;
        }

        $localAppointment = $appointment->copy()->setTimezone($timezone);
        $schedule = $member->schedules->first(fn ($schedule): bool => $schedule->is_active && $schedule->day_of_week === $localAppointment->dayOfWeek);
        if ($schedule === null) {
            return false;
        }

        $scheduledStart = Carbon::parse($localAppointment->toDateString().' '.$schedule->start_time, $timezone);
        $scheduledEnd = Carbon::parse($localAppointment->toDateString().' '.$schedule->end_time, $timezone);
        $offsetMinutes = (int) (($localAppointment->getTimestamp() - $scheduledStart->getTimestamp()) / 60);

        return $localAppointment->format('s.u') === '00.000000'
            && $offsetMinutes >= 0
            && $offsetMinutes % $member->session_duration === 0
            && $localAppointment->copy()->addMinutes($member->session_duration)->lte($scheduledEnd);
    }
}
