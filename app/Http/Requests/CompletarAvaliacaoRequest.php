<?php

namespace App\Http\Requests;

use App\Enums\MotivoAvaliacao;
use App\Models\Avaliacao;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Segundo passo de quem respondeu "Não": o motivo, uma sugestão ou ambos.
 */
class CompletarAvaliacaoRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // O que falhou. Obrigatório se não houver comentário.
            'motivo' => ['nullable', 'required_without:comentario', Rule::enum(MotivoAvaliacao::class)],
            // Sugestão para melhorar a resposta. Não deve ter dados pessoais.
            'comentario' => ['nullable', 'string', 'max:'.Avaliacao::MAXIMO_COMENTARIO],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required_without' => __('Escolha um motivo ou escreva uma sugestão.'),
        ];
    }

    /**
     * Sem JavaScript, a página volta a abrir com os erros. O segundo passo só aparece com
     * estes dados na sessão (ver x-avaliacao), por isso é preciso voltar a pô-los lá.
     */
    protected function failedValidation(Validator $validator): void
    {
        if (! $this->expectsJson()) {
            $avaliacao = $this->route('avaliacao');

            $this->session()->flash('avaliacao', [
                'pergunta' => $avaliacao->pergunta_id,
                'util' => $avaliacao->util,
                'mensagem' => '',
                'completar_url' => $this->getRequestUri(),
            ]);
        }

        parent::failedValidation($validator);
    }
}
