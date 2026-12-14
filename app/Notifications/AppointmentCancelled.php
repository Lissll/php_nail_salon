<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;

class AppointmentCancelled extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $appointmentId,
        private readonly string $serviceName,
        private readonly string $date,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Запись отменена',
            'message' => "Ваша запись на услугу «{$this->serviceName}» от {$this->date} была отменена.",
            'appointment_id' => $this->appointmentId,
        ];
    }
}