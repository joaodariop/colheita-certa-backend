<?php

namespace Modules\Support\Actions\Ticket;

use Illuminate\Support\Facades\Auth;
use Modules\Support\Ticket;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreateTicket implements CreateActionInterface
{
    public function authorize()
    {
        return Auth::check();
    }
    /**
     * @param TicketDTO $dto
     * @return Ticket
     */
    public function execute(DataTransferObject $dto): Ticket
    {
        $ticket = Ticket::create([
            'subject' => $dto->subject,
            'message' => $dto->message,
            'priority' => $dto->priority,
            'user_id' => $dto->userId,
            'department_id' => $dto->departmentId,
        ]);

        if ($dto->tagIds) {
            $ticket->tags()->attach($dto->tagIds);
        }

        $ticket->load('user', 'department', 'status', 'tags');

        return $ticket;
    }
}
