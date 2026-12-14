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

        return $this->buildSlots($member, $date, $timezone);
    }

    /**
     * Compact team availability that the AI assistant can present and book from.
     *
     * @return array<int, array{team_member_id: int, name: string, specialty: string|null, bio: string|null, session_duration: int, schedules: array<int, array{day: string, day_of_week: int, from: string, to: string}>, available_slots: array<int, array{value: string, label: string, date: string}>}>
     */
    public function availabilityForTenant(int $tenantId, string $timezone, int $days = 7, int $maxSlots = 6): array
    {
        $members = $this->memberRepository->activeWithSchedulesForTenant($tenantId);
        $start = Carbon::now($timezone)->startOfDay();
        $dayKeys = [0 => 'day_sun', 1 => 'day_mon', 2 => 'day_tue', 3 => 'day_wed', 4 => 'day_thu', 5 => 'day_fri', 6 => 'day_sat'];

        return $members->map(function (CrmTeamMember $member) use ($start, $days, $maxSlots, $timezone, $dayKeys): array {
            $schedules = $member->schedules
                ->where('is_active', true)
                ->map(fn ($schedule): array => [
                    'day' => __($dayKeys[$schedule->day_of_week] ?? 'crm_ai.day_sun'),
                    'day_of_week' => $schedule->day_of_week,
                    'from' => (string) $schedule->start_time,
                    'to' => (string) $schedule->end_time,
                ])->values()->all();

            $slots = [];
            for ($offset = 0; $offset < $days && count($slots) < $maxSlots; $offset++) {
                $date = $start->copy()->addDays($offset)->toDateString();
                foreach ($this->buildSlots($member, $date, $timezone) as $slot) {
                    $slots[] = $slot + ['date' => $date];
                    if (count($slots) >= $maxSlots) {
                        break;
                    }
                }
            }

            return [
                'team_member_id' => $member->id,
                'name' => $member->name,
                'specialty' => $member->specialty,
                'bio' => $member->bio,
                'session_duration' => $member->session_duration,
                'schedules' => $schedules,
                'available_slots' => $slots,
            ];
        })->values()->all();
    }

    /** @return array<int, array{value: string, label: string}> */
    private function buildSlots(CrmTeamMember $member, string $date, string $timezone): array
    {
        $dayOfWeek = Carbon::parse($date, $timezone)->dayOfWeek;
        $schedule = $member->schedules->first(fn ($schedule): bool => $schedule->is_active && $schedule->day_of_week === $dayOfWeek);
        if ($schedule === null) {
            return [];
        }

        $slot = Carbon::parse($date.' '.$schedule->start_time, $timezone);
        $end = Carbon::parse($date.' '.$schedule->end_time, $timezone);
        $now = Carbon::now($timezone);
        $slots = [];

        while ($slot->copy()->addMinutes($member->session_duration)->lte($end)) {
            if ($slot->gt($now)) {
                $slots[] = [
                    'value' => $slot->copy()->utc()->toIso8601String(),
                    'label' => $slot->format('H:i'),
                ];
            }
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
