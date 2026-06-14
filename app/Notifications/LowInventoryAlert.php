<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowInventoryAlert extends Notification
{
    use Queueable;

    public $product;
    public $availableCount;

    /**
     * Create a new notification instance.
     */
    public function __construct($product, $availableCount)
    {
        $this->product = $product;
        $this->availableCount = $availableCount;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail']; // Could also be ['slack'] per PRD
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Low Inventory Alert')
                    ->line("Product {$this->product->sku} is running low.")
                    ->line("Current available count: {$this->availableCount}.")
                    ->action('View Inventory', url('/'));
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
