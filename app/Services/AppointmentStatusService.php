<?php

namespace App\Services;

use App\Models\Appointment;
use App\Notifications\AppointmentCancelled;
use Illuminate\Support\Facades\DB;

class AppointmentStatusService
{
    public function change(Appointment $appointment, string $status, ?string $cancellationReason = null): void
    {
        $previousStatus = $appointment->status;

        DB::transaction(function () use ($appointment, $status, $cancellationReason): void {
            $appointment->update([
                'status' => $status,
                'cancellation_reason' => $status === Appointment::STATUS_CANCELLED
                    ? (filled($cancellationReason) ? trim($cancellationReason) : null)
                    : null,
            ]);
        });

        if ($status === Appointment::STATUS_CANCELLED && $previousStatus !== Appointment::STATUS_CANCELLED) {
            $appointment->loadMissing(['client', 'service']);
            if ($appointment->client) {
                $appointment->client->notify(new AppointmentCancelled(
                    $appointment->id,
                    $appointment->service?->name ?? 'услуга',
                    $appointment->appointment_date?->format('d.m.Y H:i') ?? '',
                    $appointment->cancellation_reason
                ));
            }
        }
    }
}