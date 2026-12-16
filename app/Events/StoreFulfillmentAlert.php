<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

final class StoreFulfillmentAlert implements ShouldBroadcastNow
{
    public function __construct(
        private readonly int $recipientId,
        private readonly int $orderId,
        private readonly string $kind,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('user.'.$this->recipientId);
    }

    public function broadcastAs(): string
    {
        return 'store-fulfillment.'.$this->kind;
    }

    public function broadcastWith(): array
    {
        return ['orderId' => $this->orderId];
    }
}
