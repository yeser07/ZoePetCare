<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;

class ListRazasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_especie' => ['sometimes', 'nullable', 'integer', 'exists:especies,id_especie'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function idEspecieFilter(): ?int
    {
        $v = $this->validated('id_especie');

        return $v !== null ? (int) $v : null;
    }

    public function pageNumber(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? 20);
    }

    public function searchQ(): ?string
    {
        $q = $this->validated('q');
        if ($q === null) {
            return null;
        }
        $t = trim((string) $q);

        return $t === '' ? null : $t;
    }
}
