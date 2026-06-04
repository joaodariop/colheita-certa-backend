<?php

namespace Modules\Support\Observers;

use Modules\Support\Ticket;

class TicketObserver
{
    public function created(Ticket $ticket): void
    {
        $ticket->status()->create();
    }
}
