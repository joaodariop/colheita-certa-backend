<?php

namespace Modules\Media\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UploadRequest extends FormRequest
{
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
            'file' => [
                'required',
                File::default()->max(config('media.uploads.max_kb_file_size')),
            ],
            'path' => [
                'nullable',
                'regex:/^[a-zA-Z0-9_\-\/]+$/', // Permite letras, números, underscores, hífens e barras
            ],
            'disk' => [
                'nullable',
                Rule::in(array_keys(config('filesystems.disks'))),
            ],
            'visibility' => [
                'nullable',
                Rule::in(['public', 'private']),
            ],
            'model' => [
                'required',
                Rule::in(array_keys(config('media.relatable_models'))),
            ],
            'model_id' => [
                'required',
                function(string $attribute, mixed $value, \Closure $fail) {
                    $modelClass = config('media.relatable_models.' . $this->input('model'));

                    if (! $modelClass || ! class_exists($modelClass)) {
                        return $fail('Modelo inválido.');
                    }

                    if (! app($modelClass)->where('id', $value)->exists()) {
                        return $fail('O ID informado não existe no modelo selecionado.');
                    }
                },
            ],
            'collection' => ['nullable'],
        ];
    }
}
