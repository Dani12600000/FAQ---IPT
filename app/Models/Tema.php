<?php

namespace App\Models;

use App\Models\Concerns\TemServicoResponsavel;
use App\Models\Concerns\TemSlugPorServico;
use App\Models\Concerns\Traduzivel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

/**
 * Um tema é de um só serviço (ver servico()) e aparece nas categorias desse serviço.
 */
#[Fillable(['servico_id', 'nome', 'nome_en', 'slug', 'descricao', 'descricao_en', 'ativo'])]
class Tema extends Model
{
    use TemServicoResponsavel;
    use TemSlugPorServico;
    use Traduzivel;

    /**
     * Categorias (do mesmo serviço) onde este tema aparece.
     *
     * @return BelongsToMany<Categoria, $this>
     */
    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'categoria_tema')
            ->using(CategoriaTema::class)
            ->withPivot('ordem');
    }

    /**
     * Perguntas do tema, pela ordem definida neste tema.
     *
     * @return BelongsToMany<Pergunta, $this>
     */
    public function perguntas(): BelongsToMany
    {
        return $this->belongsToMany(Pergunta::class, 'tema_pergunta')
            ->using(TemaPergunta::class)
            ->withPivot('ordem')
            ->orderByPivot('ordem');
    }

    /**
     * Nome para listas e escolhas no backoffice. Quem gere mais do que um serviço vê também
     * de qual é, porque dois serviços podem ter temas com o mesmo nome.
     */
    public function rotuloPara(User $user): string
    {
        return $this->servico && ($user->isAdmin() || $user->servicos->count() > 1)
            ? "{$this->nome} ({$this->servico->nome})"
            : $this->nome;
    }

    /**
     * Só os temas visíveis no site e na API.
     */
    #[Scope]
    protected function ativos(Builder $query): void
    {
        $query->where($query->qualifyColumn('ativo'), true);
    }

    /**
     * Copia o tema para outro serviço, como ponto de partida. A partir daí é só desse
     * serviço. As perguntas não são copiadas: são as mesmas nos dois.
     */
    public function copiarPara(Servico $servico): self
    {
        return DB::transaction(function () use ($servico): self {
            $copia = self::create([
                ...$this->only(['nome', 'nome_en', 'descricao', 'descricao_en', 'ativo']),
                'servico_id' => $servico->id,
                'slug' => static::slugLivre($this->slug, $servico),
            ]);

            foreach ($this->perguntas()->get() as $pergunta) {
                $copia->perguntas()->attach($pergunta, ['ordem' => $pergunta->pivot->ordem]);
            }

            return $copia;
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }
}
