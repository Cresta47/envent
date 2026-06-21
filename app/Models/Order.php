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

    public function transitionToPaid(?int $userId = null, ?string $workerId = null)
    {
        $this->ensureCanTransitionTo(OrderStatus::PAID, [OrderStatus::PENDING]);
        $this->changeState(OrderStatus::PAID, 'Order marked as paid', $userId, $workerId);

        \App\Events\OrderPaid::dispatch($this);
    }

    public function transitionToProcessing(?int $userId = null, ?string $workerId = null)
    {
        $this->ensureCanTransitionTo(OrderStatus::PROCESSING, [OrderStatus::PAID]);
        $this->changeState(OrderStatus::PROCESSING, 'Order processing started', $userId, $workerId);
    }

    public function transitionToShipped(string $trackingId, ?int $userId = null, ?string $workerId = null)
    {
        $this->ensureCanTransitionTo(OrderStatus::SHIPPED, [OrderStatus::PROCESSING]);
        $this->changeState(OrderStatus::SHIPPED, 'Order shipped with tracking ID: ' . $trackingId, $userId, $workerId);
    }

    public function transitionToDelivered(?int $userId = null, ?string $workerId = null)
    {
        $this->ensureCanTransitionTo(OrderStatus::DELIVERED, [OrderStatus::SHIPPED]);
        $this->changeState(OrderStatus::DELIVERED, 'Order delivered', $userId, $workerId);
    }

    public function transitionToCancelled(string $reason = null, ?int $userId = null, ?string $workerId = null)
    {
        if ($this->status === OrderStatus::DELIVERED) {
            throw new InvalidStateException('Cannot cancel a delivered order');
        }
        $this->changeState(OrderStatus::CANCELLED, 'Order cancelled' . ($reason ? ': ' . $reason : ''), $userId, $workerId);
    }

    private function ensureCanTransitionTo(OrderStatus $to, array $allowedFrom)
    {
        if (!in_array($this->status, $allowedFrom)) {
            throw new InvalidStateException("Cannot transition from {$this->status->value} to {$to->value}");
        }
    }

    private function changeState(OrderStatus $to, string $notes = null, ?int $userId = null, ?string $workerId = null)
    {
        $this->update(['status' => $to]);
        $this->history()->create([
            'status' => $to->value,
            'notes' => $notes,
            'user_id' => $userId ?? \Illuminate\Support\Facades\Auth::id(),
            'worker_id' => $workerId,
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
