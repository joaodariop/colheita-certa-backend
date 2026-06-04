<?php

namespace Modules\Report\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Report\Actions\Report\ReportDTO;
use Modules\Report\Enums\ReportKindEnum;
use Modules\Shared\Contracts\DTOConvertible;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};

class ReportRequest extends FormRequest implements DTOConvertible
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
     * Default value for `kind` when payload omite o campo (legacy / mobile
     * com versão antiga). Mantém zero quebra retrocompat: tudo sem kind é
     * tratado como field_harvest (relatório de safra padrão).
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('kind') || $this->kind === null || $this->kind === '') {
            $this->merge(['kind' => ReportKindEnum::FIELD_HARVEST->value]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['sometimes', Rule::in(ReportKindEnum::values())],
            'farm_id' => [$this->requirable(), 'exists:' . config('database.connections.mongodb.driver') . '.farms,id'],
            'category_id' => [$this->requirable(), 'exists:' . config('database.connections.mongodb.driver') . '.categories,id'],
            'planting_date' => [$this->requirable(), 'date'],
            'harvest_date' => [$this->requirable(), 'date'],
            // fertilization deixa de ser obrigatório: visitas técnicas
            // descritivas não têm fertilization estruturado
            'fertilization' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public static function getDTOClass(): string
    {
        return ReportDTO::class;
    }
}
