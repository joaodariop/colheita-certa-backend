<?php

namespace Modules\Support\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Shared\Contracts\DTOConvertible;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};
use Modules\Support\Actions\Ticket\TicketDTO;
use Modules\Support\Rules\Priority;

class TicketRequest extends FormRequest implements DTOConvertible
{
    use RequirableTrait, ConvertsToDTO;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subject' => [$this->requirable()],
            'message' => [$this->requirable()],
            'priority' => [$this->requirable(), new Priority()],
            'user_id' => [$this->nullable(), 'exists:users,id'],
            'department_id' => [$this->requirable(), 'exists:support_departments,id'],
            'tag_ids' => [$this->nullable(), 'array'],
            'tag_ids.*' => ['exists:support_tags,id'],
        ];
    }

    public static function getDTOClass(): string
    {
        return TicketDTO::class;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'user_id' => auth()->user()?->id,
        ]);
    }
}
