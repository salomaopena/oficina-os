<?php

namespace App\Http\Requests;

use App\Enums\MomentoDaFoto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FotoOsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('enviarFotos', $this->route('ordem'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('legenda'))) {
            $this->merge(['legenda' => Str::squish($this->input('legenda')) ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            // Primeira conferência, barata. A de verdade é ler a imagem (FotosDaOrdem).
            'fotos' => ['required', 'array', 'min:1', 'max:5'],
            'fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'momento' => ['required', Rule::enum(MomentoDaFoto::class)],
            'legenda' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function attributes(): array
    {
        return ['fotos' => 'fotos', 'fotos.*' => 'foto'];
    }

    public function messages(): array
    {
        return [
            'fotos.required' => 'Escolha ao menos uma foto.',
            'fotos.max' => 'Envie no máximo 5 fotos de cada vez.',
            'fotos.*.mimes' => 'Cada foto precisa ser JPG, PNG ou WEBP.',
            'fotos.*.max' => 'Cada foto pode ter no máximo 8 MB.',
            'fotos.*.uploaded' => 'Não foi possível enviar a foto: ela passa do limite do servidor.',
        ];
    }
}
