<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

final class StoreFulfillmentsChanged implements ShouldBroadcastNow
{
    public function broadcastOn(): Channel
    {
        return new Channel('store-fulfillments');
    }

    public function broadcastAs(): string
    {
        return 'store-fulfillments.changed';
    }

    public function broadcastConnections(): array
    {
        return ['pusher'];
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
