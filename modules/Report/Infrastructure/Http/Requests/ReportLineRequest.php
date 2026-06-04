<?php

namespace Modules\Report\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Modules\Report\Actions\ReportLine\ReportLineDTO;
use Modules\Report\Enums\AreaUnitEnum;
use Modules\Shared\Contracts\DTOConvertible;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};

class ReportLineRequest extends FormRequest implements DTOConvertible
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
            'material_ids' => [$this->requirable(), 'array'],
            'material_ids.*' => [$this->requirable(), 'exists:' . config('database.connections.mongodb.driver') . '.materials,id'],
            'width' => [$this->requirable(), 'numeric'],
            'height' => [$this->requirable(), 'numeric'],
            'area' => [$this->requirable(), 'numeric'],
            'area_unit' => [$this->requirable(), 'string', new Enum(AreaUnitEnum::class)],
            'weight' => [$this->requirable(), 'numeric'],
            'humidity' => [$this->requirable(), 'numeric'],
        ];
    }

    public static function getDTOClass(): string
    {
        return ReportLineDTO::class;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'width' => $this->replaceCommaWithDot($this->get('width')),
            'height' => $this->replaceCommaWithDot($this->get('height')),
            'area' => $this->replaceCommaWithDot($this->get('area')),
            'weight' => $this->replaceCommaWithDot($this->get('weight')),
            'humidity' => $this->replaceCommaWithDot($this->get('humidity')),
        ]);
    }

    private function replaceCommaWithDot($value): float
    {
        return (float)str_replace(',', '.', $value);
    }
}
