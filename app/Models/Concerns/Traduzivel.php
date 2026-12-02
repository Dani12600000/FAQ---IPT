<?php

namespace App\Models\Concerns;

use App\Support\Idioma;

/**
 * Campos com tradução: o português fica na coluna sem sufixo (nome) e as outras
 * línguas numa coluna com o sufixo da língua (nome_en).
 *
 * Nas vistas usa-se $servico->traduzir('nome') em vez de $servico->nome: devolve o
 * texto na língua atual (app()->getLocale()) e, se ainda não houver tradução, o
 * texto em português.
 */
trait Traduzivel
{
    public function traduzir(string $campo, ?string $idioma = null): ?string
    {
        $idioma ??= app()->getLocale();

        if ($idioma !== static::idiomaPrincipal() && $this->temTraducao($campo, $idioma)) {
            return $this->getAttribute("{$campo}_{$idioma}");
        }

        return $this->getAttribute($campo);
    }

    /**
     * Se o campo está escrito nessa língua (o português, a língua principal, está sempre).
     */
    public function temTraducao(string $campo, ?string $idioma = null): bool
    {
        $idioma ??= app()->getLocale();

        return $idioma === static::idiomaPrincipal() || filled($this->getAttribute("{$campo}_{$idioma}"));
    }

    public static function idiomaPrincipal(): string
    {
        return Idioma::principal();
    }
}
