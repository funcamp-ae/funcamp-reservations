<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class StoreFulfillmentNotification extends Notification
{
    public function __construct(private readonly int $orderId) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => 'store_fulfillment_new',
            'message' => 'store_fulfillment_order',
            'task_title' => '#'.$this->orderId,
            'url' => route('store-fulfillment.index'),
        ];
    }
}
