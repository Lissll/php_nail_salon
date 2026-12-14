<?php

namespace App\Services\DashboardStats;

use App\Models\Appointment;
use App\Models\User;

class MasterStats
{
    public function get(User $user): array
    {
        $todayStart = today()->startOfDay();
        $todayEnd = today()->endOfDay();
        $weekEnd = now()->addDays(7);

        $stats = Appointment::query()
            ->where('master_id', $user->id)
            ->selectRaw(
                "SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as my_pending_appointments,
                 SUM(CASE WHEN appointment_date BETWEEN ? AND ? THEN 1 ELSE 0 END) as my_today_appointments,
                 SUM(CASE WHEN appointment_date BETWEEN ? AND ? THEN 1 ELSE 0 END) as my_week_appointments",
                [$todayStart, $todayEnd, now(), $weekEnd]
            )
            ->first();

        return [
            'my_today_appointments' => (int) ($stats->my_today_appointments ?? 0),
            'my_pending_appointments' => (int) ($stats->my_pending_appointments ?? 0),
            'my_week_appointments' => (int) ($stats->my_week_appointments ?? 0),
        ];
    }
}