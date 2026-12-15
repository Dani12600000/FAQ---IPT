<?php

namespace App\Filament\Tables;

/**
 * Texto de ajuda das listas sem registos: diz o que fazer a seguir.
 */
class ListaVazia
{
    /**
     * @param  class-string  $modelo
     * @param  string  $artigo  Por exemplo, "um tema".
     * @param  string  $botao  Por exemplo, "Criar tema".
     */
    public static function ajuda(string $modelo, string $artigo, string $botao): string
    {
        return auth()->user()->can('create', $modelo)
            ? "Se usou a pesquisa ou os filtros, experimente limpá-los. Para criar {$artigo}, use o botão «{$botao}», em cima."
            : 'Ainda não tem nenhum serviço atribuído. Peça a um administrador que lhe atribua um serviço.';
    }
}
