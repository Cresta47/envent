<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\SlackMessage;
use App\Models\InventoryLedger;

class LowInventoryAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public $ledger;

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
        // return ['mail', 'slack']; // Slack is omitted as it requires package
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Low Inventory Alert: ' . $this->ledger->sku)
                    ->line('The available count for SKU ' . $this->ledger->sku . ' has dropped below the threshold.')
                    ->line('Current available count: ' . $this->ledger->available_count)
                    ->line('Warehouse ID: ' . $this->ledger->warehouse_id)
                    ->action('View Inventory', url('/admin/inventory'))
                    ->line('Please restock immediately.');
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
