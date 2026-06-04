<?php

namespace Modules\Sync\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Shared\Traits\RequirableTrait;

class PushRequest extends FormRequest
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
     * O app (sync.ts) envia o corpo como ARRAY de objetos de uma chave —
     *   Object.entries(tablesData).map(([t, rows]) => ({ [t]: rows }))
     *   => [ {"farms": [...]}, {"reports": [...]} ]
     * enquanto chamadas internas e os testes usam o shape OBJETO
     *   { "farms": [...], "reports": [...] }.
     *
     * Normalizamos para o shape OBJETO ANTES da validação, para que tanto a
     * regra de chaves permitidas quanto o Push action enxerguem as tabelas no
     * top-level em ambos os casos. Sem isto, num array indexado as chaves são
     * 0,1,2… e o push devolvia 200 sem gravar nada.
     */
    protected function prepareForValidation(): void
    {
        $body = $this->all();

        if (! array_is_list($body)) {
            return;
        }

        $merged = [];
        foreach ($body as $entry) {
            if (is_array($entry)) {
                $merged = array_merge($merged, $entry);
            }
        }

        $this->replace($merged);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedKeys = config('sync.push');

        return [
            '*' => function ($attribute, $value, $fail) use ($allowedKeys) {
                if (!in_array($attribute, $allowedKeys)) {
                    $fail("The key {$attribute} is not allowed.");
                }
            },
        ];
    }
}
