<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowInventoryAlert extends Notification
{
    use Queueable;

    public $productId;
    public $sku;
    public $availableCount;

    /**
     * Create a new notification instance.
     */
    public function __construct($productId, $sku, $availableCount)
    {
        $this->productId = $productId;
        $this->sku = $sku;
        $this->availableCount = $availableCount;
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
                    ->subject('Low Inventory Alert')
                    ->line("Low inventory detected for Product ID: {$this->productId} (SKU: {$this->sku}).")
                    ->line("Current available count: {$this->availableCount}.")
                    ->action('View Inventory', url('/'))
                    ->line('Please restock soon!');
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
