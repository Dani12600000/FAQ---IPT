<?php

namespace App\Models\Concerns;

use App\Models\Servico;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conteúdo (categoria, tema ou pergunta) com um serviço responsável. Só os editores desse
 * serviço o podem alterar. As categorias e os temas são só desse serviço; as perguntas podem
 * também ser usadas nos temas de outros, que não as alteram.
 */
trait TemServicoResponsavel
{
    /**
     * @return BelongsTo<Servico, $this>
     */
    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    /**
     * Só os registos que a pessoa pode alterar (todos, no caso do administrador).
     */
    #[Scope]
    protected function geridosPor(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->whereIn($query->qualifyColumn('servico_id'), $user->servicos->modelKeys());
    }
}
