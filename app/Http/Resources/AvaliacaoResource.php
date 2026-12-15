<?php

namespace App\Http\Resources;

use App\Http\Controllers\AvaliacaoController;
use App\Models\Avaliacao;
use Dedoc\Scramble\Attributes\SchemaName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Avaliacao
 */
#[SchemaName('Avaliacao')]
class AvaliacaoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $temSugestao = $this->motivo !== null || filled($this->comentario);

        return [
            'util' => $this->util,
            'motivo' => $this->motivo?->value,
            'comentario' => $this->comentario,
            // Agradecimento pronto a mostrar à pessoa, na língua do pedido.
            'mensagem' => $temSugestao
                ? AvaliacaoController::agradecimentoDaSugestao()
                : AvaliacaoController::agradecimento($this->util),
            // Para onde enviar (PATCH) o motivo e a sugestão. Null se foi útil ou se já os tem.
            'completar_url' => $temSugestao ? null : $this->urlParaCompletar('api.avaliacoes.completar'),
        ];
    }
}
