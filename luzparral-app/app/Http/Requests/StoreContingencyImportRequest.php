<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContingencyImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->canImportContingencies() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $fileRules = match ($this->string('source')->toString()) {
            'synthetic_csv_v1' => ['mimes:csv,txt', 'max:2048'],
            'power_on_snapshot_v1' => ['mimes:zip', 'max:20480'],
            default => ['mimes:csv,txt,zip', 'max:20480'],
        };

        return [
            'source' => ['required', Rule::in(['synthetic_csv_v1', 'power_on_snapshot_v1'])],
            'file' => ['required', 'file', ...$fileRules],
            'checksum' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'source.in' => 'La fuente de importación seleccionada no está disponible.',
            'file.required' => 'Seleccione un archivo validado.',
            'file.mimes' => $this->string('source')->toString() === 'power_on_snapshot_v1'
                ? 'La captura Power On debe utilizar extensión ZIP.'
                : 'El archivo CSV SIGCEL debe utilizar extensión CSV o TXT.',
            'file.max' => $this->string('source')->toString() === 'power_on_snapshot_v1'
                ? 'La captura Power On no puede superar 20 MB.'
                : 'El archivo CSV SIGCEL no puede superar 2 MB.',
            'checksum.required' => 'Valide nuevamente el archivo antes de importarlo.',
            'checksum.regex' => 'La validación previa del archivo no es válida.',
        ];
    }
}
