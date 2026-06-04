<?php

namespace Modules\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, BelongsToMany, HasMany, HasOne};
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Support\Enums\TicketPriorityEnum;
use Modules\Support\Enums\TicketStatusEnum;
use Modules\Support\Infrastructure\Database\Factories\TicketFactory;
use Modules\Tenant\Tenant;
use Modules\User\User;

class Ticket extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'support_tickets';

    protected $guarded = [];

    protected $withCount = ['replies'];

    protected $casts = [
        'priority' => TicketPriorityEnum::class,
    ];

    protected static function newFactory(): TicketFactory
    {
        return TicketFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(TicketStatus::class);
    }

    public function status(): HasOne
    {
        return $this->hasOne(TicketStatus::class)->latestOfMany();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, TicketTag::class);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($query) use ($search) {
            $query
                ->whereFullText(['subject', 'message'], $search)
                ->orWhere(function ($query) use ($search) {
                    $query->where('subject', 'LIKE', "%{$search}%")
                        ->orWhere('message', 'LIKE', "%{$search}%");
                })
                ->orWhereHas('replies', function (Builder $query) use ($search) {
                    $query->whereFullText('message', $search)
                        ->orWhere('message', 'LIKE', "%{$search}%");
                });
        });
    }

    public function scopePriority(Builder $query, string|int $value): Builder
    {
        return $query->where('priority', TicketPriorityEnum::tryFromValue($value));
    }

    public function scopeStatus(Builder $query, string $value): Builder
    {
        return $query->whereHas('status', fn($query) => $query->where('status', TicketStatusEnum::from($value)));
    }

    public function scopeTag(Builder $query, Tag|string $tag): Builder
    {
        $id = $tag instanceof Tag ? $tag->id : $tag;
        return $query->whereHas('tags', fn($query) => $query->where('id', $id));
    }
}
