<?php

namespace App\Services\DashboardStats;

use App\Models\Appointment;
use App\Models\User;

class ClientStats
{
    public function get(User $user): array
    {
        $stats = Appointment::query()
            ->where('client_id', $user->id)
            ->selectRaw(
                "COUNT(*) as my_appointments,
                 SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as my_completed_appointments,
                 SUM(CASE WHEN appointment_date > ? AND status NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END) as my_upcoming_appointments",
                [now()]
            )
            ->first();

        return [
            'my_appointments' => (int) ($stats->my_appointments ?? 0),
            'my_upcoming_appointments' => (int) ($stats->my_upcoming_appointments ?? 0),
            'my_completed_appointments' => (int) ($stats->my_completed_appointments ?? 0),
        ];
    }
}