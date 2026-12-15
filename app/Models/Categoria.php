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
 * Uma categoria é de um só serviço (ver servico()), que a organiza como quiser.
 */
#[Fillable(['servico_id', 'nome', 'nome_en', 'slug', 'descricao', 'descricao_en', 'ordem', 'ativo'])]
class Categoria extends Model
{
    use TemServicoResponsavel;
    use TemSlugPorServico;
    use Traduzivel;

    protected static function booted(): void
    {
        // Uma categoria nova sem ordem indicada vai para o fim da lista do serviço.
        static::creating(function (self $categoria): void {
            $categoria->ordem ??= static::where('servico_id', $categoria->servico_id)->max('ordem') + 1;
        });
    }

    /**
     * Temas da categoria, pela ordem definida nesta categoria.
     *
     * @return BelongsToMany<Tema, $this>
     */
    public function temas(): BelongsToMany
    {
        return $this->belongsToMany(Tema::class, 'categoria_tema')
            ->using(CategoriaTema::class)
            ->withPivot('ordem')
            ->orderByPivot('ordem');
    }

    /**
     * Copia a categoria e os seus temas para outro serviço, como ponto de partida. A partir
     * daí é só desse serviço. As perguntas não são copiadas: são as mesmas nos dois.
     */
    public function copiarPara(Servico $servico): self
    {
        return DB::transaction(function () use ($servico): self {
            $copia = self::create([
                ...$this->only(['nome', 'nome_en', 'descricao', 'descricao_en', 'ativo']),
                'servico_id' => $servico->id,
                'slug' => static::slugLivre($this->slug, $servico),
            ]);

            foreach ($this->temas()->get() as $tema) {
                $copia->temas()->attach($tema->copiarPara($servico), ['ordem' => $tema->pivot->ordem]);
            }

            return $copia;
        });
    }

    /**
     * Só as categorias visíveis no site e na API.
     */
    #[Scope]
    protected function ativas(Builder $query): void
    {
        $query->where($query->qualifyColumn('ativo'), true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
            'ativo' => 'boolean',
        ];
    }
}
