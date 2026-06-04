<?php

namespace Modules\Support\Listeners;

use Modules\Support\Enums\TicketStatusEnum;
use Modules\Support\Events\TicketReplied;

class UpdateTicketStatus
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
    public function handle(TicketReplied $event): void
    {
        $reply = $event->reply;

        // TODO: Implement the real logic
        $isOperatorReply = $reply->user->email === 'admin@resolutodigital.com.br';

        $ticketStatus = $isOperatorReply
            ? TicketStatusEnum::ANSWERED
            : TicketStatusEnum::CUSTOMER_REPLY;

        $reply->ticket->status()->create(['status' => $ticketStatus]);
    }
}
