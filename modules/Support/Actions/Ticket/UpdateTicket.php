<?php

namespace Modules\Support\Actions\Ticket;

use Illuminate\Database\Eloquent\Model;
use Modules\Support\Ticket;
use Modules\Shared\Contracts\{DataTransferObject, UpdateActionInterface};

class UpdateTicket implements UpdateActionInterface
{
    /**
     * @param Ticket $model
     * @param TicketDTO $dto
     * @return Ticket
     */
    public function execute(Model $model, DataTransferObject $dto): Ticket
    {
        $model->update(array_filter([
            'subject' => $dto->subject,
            'message' => $dto->message,
            'priority' => $dto->priority,
            'user_id' => $dto->userId,
            'department_id' => $dto->departmentId,
        ]));

        if ($dto->tagIds) {
            $model->tags()->sync($dto->tagIds);
        }

        $model->refresh();
        $model->load('user', 'department', 'status', 'tags');

        return $model;
    }
}
