<?php

namespace Modules\Subscription\Listeners\AppStore;

use Imdhemy\Purchases\Events\AppStore\Refund;

class CancelUserSubscription
{
    public function handle(Refund $event): void
    {
        $event->getServerNotification();

        $event->getSubscription();
    }
}
