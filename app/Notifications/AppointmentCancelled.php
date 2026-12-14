<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentCancelled extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $appointmentId,
        private readonly string $serviceName,
        private readonly string $date,
        private readonly ?string $reason = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $message = "Ваша запись на услугу «{$this->serviceName}» от {$this->date} была отменена.";

        if (filled($this->reason)) {
            $message .= ' Причина: ' . trim($this->reason);
        }

        return [
            'title' => 'Запись отменена',
            'message' => $message,
            'appointment_id' => $this->appointmentId,
        ];
    }
}