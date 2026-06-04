<?php

namespace Modules\Permission\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Permission\Actions\Role\RoleDTO;
use Modules\Shared\Contracts\DTOConvertible;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};

class RoleRequest extends FormRequest implements DTOConvertible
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
            'name' => [$this->requirable(), 'string', 'max:255', $this->uniqueName()],
            'guard_name' => [$this->requirable(), 'string', 'max:255'],
            'permissions' => [$this->requirable(), 'array'],
            'permissions.*' => [
                function ($attribute, $value, $fail) {
                    if (!\DB::table('permissions')->where('name', $value)->orWhere('id', $value)->exists()) {
                        $fail('The selected ' . $attribute . ' is invalid.');
                    }
                },
            ],
        ];
    }

    protected function uniqueName(): string
    {
        $rule = 'unique:roles,name';

        return !$this->isUpdating()
            ? $rule
            : $rule . ',' . $this->route('role');
    }

    protected function prepareForValidation(): void
    {
        $permissions = array_filter($this->get('permissions', []));

        $this->merge([
            'guard_name' => $this->guard_name ?? 'web',
            'permissions' => $permissions,
        ]);
    }

    public static function getDTOClass(): string
    {
        return RoleDTO::class;
    }
}
