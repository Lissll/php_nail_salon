<?php

namespace App\Services\DashboardStats;

use App\Models\Appointment;
use App\Models\User;

class AdminStats
{
    public function get(): array
    {
        $todayStart = today()->startOfDay();
        $todayEnd = today()->endOfDay();

        $stats = Appointment::query()->selectRaw(
            "COUNT(*) as total_appointments,
             SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_appointments,
             SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_appointments,
             SUM(CASE WHEN appointment_date BETWEEN ? AND ? THEN 1 ELSE 0 END) as today_appointments",
            [$todayStart, $todayEnd]
        )->first();

        return [
            'total_appointments' => (int) ($stats->total_appointments ?? 0),
            'pending_appointments' => (int) ($stats->pending_appointments ?? 0),
            'completed_appointments' => (int) ($stats->completed_appointments ?? 0),
            'today_appointments' => (int) ($stats->today_appointments ?? 0),
            'total_users' => User::count(),
            'total_masters' => User::where('role', User::ROLE_MASTER)->count(),
        ];
    }
}