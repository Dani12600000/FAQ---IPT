<?php

namespace App\Models\Concerns;

use App\Models\Servico;

/**
 * Categorias e temas: o slug só tem de ser único dentro do serviço, porque o endereço
 * é /{servico}/{categoria}/{tema}.
 */
trait TemSlugPorServico
{
    /**
     * O slug pedido ou, se o serviço já o usar, o mesmo com -2, -3...
     */
    protected static function slugLivre(string $slug, Servico $servico): string
    {
        $livre = $slug;

        for ($i = 2; static::where('servico_id', $servico->id)->where('slug', $livre)->exists(); $i++) {
            $livre = "{$slug}-{$i}";
        }

        return $livre;
    }
}
