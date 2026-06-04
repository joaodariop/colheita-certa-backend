<?php

namespace Modules\Report\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Report\Actions\Material\MaterialDTO;
use Modules\Shared\Contracts\DTOConvertible;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};

class MaterialRequest extends FormRequest implements DTOConvertible
{
    use RequirableTrait, ConvertsToDTO;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => [$this->requirable(), 'exists:' . config('database.connections.mongodb.driver') . '.categories,id'],
            'supplier_id' => [$this->requirable(), 'exists:' . config('database.connections.mongodb.driver') . '.suppliers,id'],
            'name' => [$this->requirable(), 'string', 'max:60'],
            'species' => [$this->nullable(), 'string'],
            'common_name' => [$this->nullable(), 'string'],
            'sack_weight' => [$this->nullable(), 'numeric'],
        ];
    }

    public static function getDTOClass(): string
    {
        return MaterialDTO::class;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sack_weight' => $this->replaceCommaWithDot($this->get('sack_weight')),
        ]);
    }

    private function replaceCommaWithDot($value): float
    {
        return (float)str_replace(',', '.', $value);
    }
}
