<?php

namespace Modules\Support;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class TicketTag extends Pivot
{
    use HasFactory;

    protected $table = 'support_ticket_tags';
}
