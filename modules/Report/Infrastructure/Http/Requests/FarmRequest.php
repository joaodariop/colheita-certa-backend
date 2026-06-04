<?php

namespace Modules\Report\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Report\Actions\Farm\FarmDTO;
use Modules\Shared\Contracts\DTOConvertible;
use Modules\Shared\Traits\{ConvertsToDTO, RequirableTrait};
use Modules\Tenant\Tenant;

class FarmRequest extends FormRequest implements DTOConvertible
{
    use RequirableTrait, ConvertsToDTO;

    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Normalize tenant_id BEFORE validation to prevent spoofing. An authenticated
     * tenant can only create/update farms in their OWN ownership tree — we resolve
     * to ownerTenantId() which accounts for corporate_member → parent redirection.
     * Any tenant_id supplied in the body is ignored.
     */
    protected function prepareForValidation(): void
    {
        $user = $this->user();
        if ($user instanceof Tenant) {
            $this->merge(['tenant_id' => $user->ownerTenantId()]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [$this->requirable()],
            'owner' => [$this->nullable()],
            'technician' => [$this->nullable()],
            'tenant_id' => ['required', 'string'],

            // Geo IBGE: required on create. On update we accept the same shape
            // for consistency — controller decides when to skip via $sometimes.
            'state_id' => [$this->requirable(), 'integer', 'exists:states,id'],
            'city_id' => [
                $this->requirable(),
                'integer',
                Rule::exists('cities', 'id')->where(function ($q) {
                    $q->where('state_id', $this->input('state_id'));
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'city_id.exists' => 'A cidade selecionada não pertence ao estado informado.',
        ];
    }

    public static function getDTOClass(): string
    {
        return FarmDTO::class;
    }
}
