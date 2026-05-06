<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RateChangeNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly object $change) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $bankName = $this->change->bank_name ?? 'all banks';
        $direction = $this->change->direction === 'up' ? 'increased' : 'decreased';

        return (new MailMessage)
            ->subject('Exchange rate changed by '.$this->change->change_percent.'%')
            ->greeting('Exchange rate alert')
            ->line($this->change->currency_code.' '.$this->change->rate_kind.' rate at '.$bankName.' '.$direction.' by '.abs((float) $this->change->change_percent).'%.')
            ->line('Previous rate: '.$this->change->previous_rate)
            ->line('Current rate: '.$this->change->current_rate)
            ->line('Detected at: '.$this->change->detected_at);
    }
}
