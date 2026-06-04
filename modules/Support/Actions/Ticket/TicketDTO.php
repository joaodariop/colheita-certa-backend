<?php

namespace Modules\Support\Actions\Ticket;

use Modules\Shared\Contracts\DataTransferObject;
use Modules\Support\Enums\TicketPriorityEnum;

readonly class TicketDTO implements DataTransferObject
{
    public function __construct(
        public ?string             $subject,
        public ?string             $message,
        public ?TicketPriorityEnum $priority,
        public ?string             $userId,
        public ?string             $departmentId,
        public ?array              $tagIds,
    )
    {
        //
    }

    public static function fromArray(array $data): static
    {
        return new static(
            subject: $data['subject'] ?? null,
            message: $data['message'] ?? null,
            priority: !empty($data['priority']) ? TicketPriorityEnum::tryFromValue($data['priority']) : null,
            userId: $data['user_id'] ?? null,
            departmentId: $data['department_id'] ?? null,
            tagIds: $data['tag_ids'] ?? null,
        );
    }
}
