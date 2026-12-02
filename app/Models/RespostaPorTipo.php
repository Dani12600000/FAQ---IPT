<?php

namespace App\Models;

use App\Models\Concerns\Traduzivel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Resposta de uma pergunta para um tipo de pessoa específico.
 */
// O Laravel pluralizaria o nome da tabela em inglês, por isso é indicado aqui.
#[Table('pergunta_tipo_pessoa')]
#[Fillable(['pergunta_id', 'tipo_pessoa_id', 'resposta', 'resposta_en'])]
class RespostaPorTipo extends Model
{
    use Traduzivel;

    /**
     * @return BelongsTo<Pergunta, $this>
     */
    public function pergunta(): BelongsTo
    {
        return $this->belongsTo(Pergunta::class);
    }

    /**
     * @return BelongsTo<TipoPessoa, $this>
     */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoPessoa::class, 'tipo_pessoa_id');
    }

    /**
     * Guarda também uma cópia sem HTML para a pesquisa, tal como Pergunta faz.
     */
    protected function resposta(): Attribute
    {
        return Attribute::make(
            set: fn (string $html): array => [
                'resposta' => $html,
                'resposta_texto' => Pergunta::textoSemHtml($html),
            ],
        );
    }

    /**
     * Resposta em inglês (opcional), tal como em Pergunta.
     */
    protected function respostaEn(): Attribute
    {
        return Attribute::make(
            set: fn (?string $html): array => Pergunta::traducaoComTexto('resposta_en', $html),
        );
    }

    /**
     * Resposta na língua atual (ou em português, sem tradução), sem HTML perigoso.
     */
    public function respostaSegura(): string
    {
        return Str::sanitizeHtml($this->traduzir('resposta'));
    }
}
