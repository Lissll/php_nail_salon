<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Service;
use Carbon\Carbon;

class AppointmentScheduleService
{
    public function workingHours(Carbon $date): array
    {
        return $date->isWeekend() ? [10, 19] : [9, 21];
    }

    public function workingHoursDescription(): string
    {
        return 'Пн–Пт: 9:00–21:00 · Сб–Вс: 10:00–19:00';
    }

    public function withinWorkingHours(Carbon $start, int $duration): bool
    {
        [$from, $to] = $this->workingHours($start);
        $open = $start->copy()->startOfDay()->addHours($from);
        $close = $start->copy()->startOfDay()->addHours($to);
        return $start->gte($open) && $start->copy()->addMinutes($duration)->lte($close);
    }

    public function overlaps(Carbon $start, int $duration, Carbon $otherStart, int $otherDuration): bool
    {
        return $start->lt($otherStart->copy()->addMinutes($otherDuration))
            && $start->copy()->addMinutes($duration)->gt($otherStart);
    }

    public function hasConflict(int $masterId, Carbon $start, int $duration, array $pending = [], ?int $exceptId = null): bool
    {
        $appointments = Appointment::query()->select(['id', 'service_id', 'appointment_date'])->with('service:id,duration')->where('master_id', $masterId)
            ->whereBetween('appointment_date', [$start->copy()->startOfDay(), $start->copy()->endOfDay()])
            ->where('status', '!=', Appointment::STATUS_CANCELLED)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))->get();

        foreach ($appointments as $appointment) {
            if ($this->overlaps($start, $duration, Carbon::parse($appointment->appointment_date), $appointment->service->duration)) {
                return true;
            }
        }

        foreach ($pending as $slot) {
            if ((int) $slot['master_id'] === $masterId && $this->overlaps($start, $duration, $slot['datetime'], $slot['duration'])) {
                return true;
            }
        }

        return false;
    }

    public function slots(int $masterId, string $date, Service $service): array
    {
        $day = Carbon::parse($date);
        if ($day->lt(today())) return [];
        [$from, $to] = $this->workingHours($day);
        $busy = Appointment::query()->select(['id', 'service_id', 'appointment_date'])->with('service:id,duration')->where('master_id', $masterId)
            ->whereBetween('appointment_date', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])->where('status', '!=', Appointment::STATUS_CANCELLED)->get();
        $result = ['available' => [], 'busy' => []];
        $cursor = $day->copy()->startOfDay()->addHours($from);
        $close = $day->copy()->startOfDay()->addHours($to);
        while ($cursor->copy()->addMinutes($service->duration)->lte($close)) {
            $end = $cursor->copy()->addMinutes($service->duration);
            $isBusy = $cursor->lte(now()->addMinutes(10));
            foreach ($busy as $appointment) {
                if ($this->overlaps($cursor, $service->duration, Carbon::parse($appointment->appointment_date), $appointment->service->duration)) {
                    $isBusy = true;
                    break;
                }
            }
            $result[$isBusy ? 'busy' : 'available'][] = $cursor->format('H:i');
            $cursor->addMinutes(30);
        }
        return $result;
    }
}