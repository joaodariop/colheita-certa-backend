<?php

namespace Modules\Report\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Report\Actions\Category\CategoryDTO;
use Modules\Shared\Contracts\DTOConvertible;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};

class CategoryRequest extends FormRequest implements DTOConvertible
{
    use RequirableTrait, ConvertsToDTO;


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
        return CategoryDTO::class;
    }
}
