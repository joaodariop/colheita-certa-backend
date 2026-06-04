<?php

namespace Modules\Support\Listeners;

use Modules\Support\Events\TicketCreated;

class SendTicketCreatedNotification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(TicketCreated $event): void
    {
        //
    }
}
