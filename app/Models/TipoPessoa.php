<?php

namespace App\Models;

use App\Models\Concerns\Traduzivel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tipo de pessoa a quem se destina uma resposta (aluno, docente, funcionário...).
 * "Visitante" não é um tipo: é a resposta geral da pergunta.
 */
#[Fillable(['nome', 'nome_en', 'slug', 'ordem', 'ativo'])]
class TipoPessoa extends Model
{
    use Traduzivel;

    /**
     * @return HasMany<RespostaPorTipo, $this>
     */
    public function respostas(): HasMany
    {
        return $this->hasMany(RespostaPorTipo::class);
    }

    #[Scope]
    protected function ativas(Builder $query): void
    {
        $query->where($query->qualifyColumn('ativo'), true);
    }

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'ordem' => 'integer',
        ];
    }
}
