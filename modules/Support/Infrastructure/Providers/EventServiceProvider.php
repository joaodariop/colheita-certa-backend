<?php

namespace Modules\Support\Infrastructure\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as BaseEventServiceProvider;
use Modules\Support\Listeners\{SendTicketCreatedNotification, UpdateTicketStatus};
use Modules\Support\Events\{TicketCreated, TicketReplied};
use Modules\Support\Observers\TicketObserver;
use Modules\Support\Ticket;

class EventServiceProvider extends BaseEventServiceProvider
{
    protected $listen = [
        TicketCreated::class => [
            // SendTicketCreatedNotification::class,
        ],
        TicketReplied::class => [
            UpdateTicketStatus::class,
            // SendTicketRepliedNotification::class,
        ],
    ];

    public function boot(): void
    {
        parent::boot();
        Ticket::observe(TicketObserver::class);
    }
}
