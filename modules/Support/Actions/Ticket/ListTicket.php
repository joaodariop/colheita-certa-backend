<?php

namespace Modules\Support\Actions\Ticket;

use Modules\Support\Ticket;
use Spatie\QueryBuilder\{AllowedFilter, QueryBuilder};

class ListTicket
{
    public function execute($subject = Ticket::class)
    {
        return QueryBuilder::for($subject)
            ->allowedSorts(['subject', 'priority', 'created_at'])
            ->defaultSort('priority', '-created_at')
            ->allowedIncludes([
                'user',
                'department',
                'replies',
                'replies.user',
                'statuses',
                'status',
                'tags',
            ])
            ->allowedFilters([
                AllowedFilter::scope('search'),
                AllowedFilter::exact('user', 'user_id'),
                AllowedFilter::exact('department', 'department_id'),
                AllowedFilter::scope('priority'),
                AllowedFilter::scope('status'),
                AllowedFilter::scope('tag'),
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());
    }
}
