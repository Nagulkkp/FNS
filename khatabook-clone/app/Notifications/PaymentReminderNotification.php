<?php

namespace App\Notifications;

use App\Models\Reminder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReminderNotification extends Notification
{
    use Queueable;

    public function __construct(public Reminder $reminder) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $balance = money($notifiable->current_balance);

        return (new MailMessage)
            ->subject('Payment Reminder from ' . app_setting('company_name'))
            ->greeting('Dear ' . $notifiable->name . ',')
            ->line($this->reminder->message)
            ->line('Your current outstanding balance is ' . $balance . '.')
            ->line('Kindly clear your dues at the earliest.')
            ->salutation('Regards, ' . app_setting('company_name'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'reminder_id' => $this->reminder->id,
            'message' => $this->reminder->message,
        ];
    }
}
