<?php

namespace App\Http\Requests;

use App\Models\Csv;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueCsvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-csv') ?? false;
    }

    public function rules(): array
    {
        return [
            'dni' => ['required', 'string', 'max:32'],
            'nombre' => ['required', 'string', 'max:120'],
            'apellidos' => ['required', 'string', 'max:120'],
            'correo' => ['required', 'email', 'max:254'],
            'tipoDocumento' => ['required', Rule::in(Csv::DOCUMENT_TYPES)],
            'archivo' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
