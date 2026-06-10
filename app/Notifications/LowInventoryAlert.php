<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\InventoryLedger;

class LowInventoryAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public InventoryLedger $ledger;

    /**
     * Create a new notification instance.
     */
    public function __construct(InventoryLedger $ledger)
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
                    ->subject('Low Inventory Alert: ' . $this->ledger->sku)
                    ->line('The available inventory for SKU ' . $this->ledger->sku . ' has dropped below the threshold.')
                    ->line('Current available count: ' . $this->ledger->available_count)
                    ->action('View Inventory', url('/'))
                    ->line('Please restock soon.');
    }
}
