<?php

namespace Modules\Permission\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};
use Modules\Permission\Actions\Permission\PermissionDTO;
use Modules\Shared\Contracts\DTOConvertible;

class PermissionRequest extends FormRequest implements DTOConvertible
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
            'name' => [$this->requirable(), 'string', 'max:255', 'unique:permissions,name'],
            'guard_name' => [$this->requirable(), 'string', 'max:255'],
            'description' => [$this->nullable(), 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'guard_name' => $this->guard_name ?? 'web',
        ]);
    }

    public static function getDTOClass(): string
    {
        return PermissionDTO::class;
    }
}
