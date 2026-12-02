<?php

namespace App\Support;

/**
 * Pequenas ajudas para as línguas do site (ver config/faq.php e o middleware DefinirIdioma).
 */
class Idioma
{
    /**
     * Línguas disponíveis, com a principal (português) em primeiro.
     *
     * @return list<string>
     */
    public static function disponiveis(): array
    {
        return config('faq.idiomas');
    }

    public static function principal(): string
    {
        return static::disponiveis()[0];
    }

    public static function atual(): string
    {
        return app()->getLocale();
    }

    /**
     * Nome de cada língua escrito nessa própria língua, para o seletor do site.
     */
    public static function nome(string $idioma): string
    {
        return match ($idioma) {
            'pt' => 'Português',
            'en' => 'English',
            default => strtoupper($idioma),
        };
    }

    /**
     * Código para o atributo lang do HTML (pt-PT em vez de pt, para não ser lido como português do Brasil).
     */
    public static function codigoHtml(?string $idioma = null): string
    {
        $idioma ??= static::atual();

        return $idioma === 'pt' ? 'pt-PT' : $idioma;
    }

    /**
     * Parâmetros a juntar a route() para um endereço abrir na língua atual.
     * Na língua principal não é preciso nenhum. Exemplo: route('faq.canonica', [$slug, ...Idioma::parametros()]).
     *
     * @return array<string, string>
     */
    public static function parametros(?string $idioma = null): array
    {
        $idioma ??= static::atual();

        return $idioma === static::principal() ? [] : ['lang' => $idioma];
    }
}
