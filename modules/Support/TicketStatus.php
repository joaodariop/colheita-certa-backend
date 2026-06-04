<?php

namespace Modules\Support;

use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Support\Enums\TicketStatusEnum;

class TicketStatus extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'support_ticket_statuses';

    protected $guarded = [];

    protected $casts = [
        'status' => TicketStatusEnum::class,
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
