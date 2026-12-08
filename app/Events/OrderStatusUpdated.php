<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Order $order;

    public string $action;

    public function __construct(Order $order, string $action = 'status_updated')
    {
        $this->order = $order->load(['table', 'orderItems.product']);
        $this->action = $action;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('kitchen'),
        ];
    }
}
