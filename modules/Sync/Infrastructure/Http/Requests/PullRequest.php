<?php

namespace Modules\Sync\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Shared\Traits\RequirableTrait;

class PullRequest extends FormRequest
{
    use RequirableTrait;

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
            'models' => [$this->requirable(), 'array'],
            'models.*' => [$this->requirable(), 'string', 'in:' . implode(',', config('sync.pull'))],
            'from' => [$this->nullable(), Rule::date()->format('Y-m-d H:i:s')],
            'chunk_size' => ['sometimes', 'integer', 'min:5', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'models' => $this->input('models', config('sync.pull')),
        ]);
    }
}
