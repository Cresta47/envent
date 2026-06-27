<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidStateException;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['customer_id', 'status', 'idempotency_key'];

    protected $casts = [
        'status' => OrderStatus::class,
    ];

    public function transitionToPaid()
    {
        $this->ensureCanTransitionTo(OrderStatus::PAID, [OrderStatus::PENDING]);
        $this->changeState(OrderStatus::PAID, 'Order marked as paid');

        \App\Events\OrderPaid::dispatch($this);
    }

    public function transitionToProcessing()
    {
        $this->ensureCanTransitionTo(OrderStatus::PROCESSING, [OrderStatus::PAID]);
        $this->changeState(OrderStatus::PROCESSING, 'Order processing started');
    }

    public function transitionToShipped(string $trackingId)
    {
        $this->ensureCanTransitionTo(OrderStatus::SHIPPED, [OrderStatus::PROCESSING]);
        $this->changeState(OrderStatus::SHIPPED, 'Order shipped with tracking ID: ' . $trackingId);
    }

    public function transitionToDelivered()
    {
        $this->ensureCanTransitionTo(OrderStatus::DELIVERED, [OrderStatus::SHIPPED]);
        $this->changeState(OrderStatus::DELIVERED, 'Order delivered');
    }

    public function transitionToCancelled(string $reason = null)
    {
        if ($this->status === OrderStatus::DELIVERED) {
            throw new InvalidStateException('Cannot cancel a delivered order');
        }
        $this->changeState(OrderStatus::CANCELLED, 'Order cancelled' . ($reason ? ': ' . $reason : ''));
    }

    private function ensureCanTransitionTo(OrderStatus $to, array $allowedFrom)
    {
        if (!in_array($this->status, $allowedFrom)) {
            throw new InvalidStateException("Cannot transition from {$this->status->value} to {$to->value}");
        }
    }

    private function changeState(OrderStatus $to, string $notes = null)
    {
        $this->update(['status' => $to]);

        $userId = auth()->id();
        $context = null;

        if (!$userId && app()->runningInConsole()) {
            $context = 'System Worker / CLI';
        } elseif (request()->routeIs('webhooks.*')) {
            $context = 'Webhook / External API';
        }

        $this->history()->create([
            'user_id' => $userId,
            'status' => $to->value,
            'notes' => $notes,
            'context' => $context,
        ]);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function history()
    {
        return $this->hasMany(OrderHistory::class);
    }
}
