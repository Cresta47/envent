<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowInventoryAlert extends Notification
{
    use Queueable;

    public $ledger;

    /**
     * Create a new notification instance.
     */
    public function __construct($ledger)
    {
        $this->ledger = $ledger;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Low Inventory Alert for ' . $this->ledger->sku)
                    ->line('The inventory for SKU ' . $this->ledger->sku . ' has dropped below the threshold.')
                    ->line('Current Available Count: ' . $this->ledger->available_count)
                    ->action('View Inventory', url('/admin/inventory/' . $this->ledger->id))
                    ->line('Please restock soon.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
