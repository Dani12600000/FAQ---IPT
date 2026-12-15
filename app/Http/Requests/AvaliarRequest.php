<?php

namespace App\Http\Requests;

use App\Enums\MotivoAvaliacao;
use App\Models\Avaliacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Esta resposta foi útil?", usado pelo site e pela API. O motivo e a sugestão podem vir
 * logo aqui ou depois, num segundo pedido (ver CompletarAvaliacaoRequest).
 */
class AvaliarRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // Só se pergunta o que falhou a quem respondeu "Não".
        $soComNao = Rule::prohibitedIf(fn (): bool => $this->boolean('util'));

        return [
            // Se a resposta foi útil.
            'util' => ['required', 'boolean'],
            // O que falhou (só com `util: false`).
            'motivo' => ['nullable', Rule::enum(MotivoAvaliacao::class), $soComNao],
            // Sugestão para melhorar a resposta (só com `util: false`). Não deve ter dados pessoais.
            'comentario' => ['nullable', 'string', 'max:'.Avaliacao::MAXIMO_COMENTARIO, $soComNao],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prohibited' => __('O motivo e a sugestão só se enviam quando a resposta não foi útil.'),
        ];
    }
}
