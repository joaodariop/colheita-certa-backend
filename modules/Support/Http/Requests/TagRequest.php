<?php

namespace Modules\Support\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Support\Actions\Tag\TagDTO;
use Modules\Shared\Contracts\DTOConvertible;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};

class TagRequest extends FormRequest implements DTOConvertible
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
            'name' => [$this->requirable(), 'string', 'max:60'],
        ];
    }

    public static function getDTOClass(): string
    {
        return TagDTO::class;
    }
}
