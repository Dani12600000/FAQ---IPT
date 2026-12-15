<?php

namespace App\Filament\Forms;

use App\Models\Categoria;
use App\Models\Tema;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;

/**
 * Campos ligados aos serviços de quem está a editar.
 */
class CampoServicoResponsavel
{
    /**
     * Serviço responsável por uma pergunta. Um editor só pode escolher os seus serviços.
     */
    public static function make(): Select
    {
        return Select::make('servico_id')
            ->label('Serviço responsável')
            ->relationship('servico', 'nome', fn (Builder $query) => $query->geridosPor(static::utilizador()))
            ->required()
            ->preload()
            // Um editor de um só serviço não tem de o escolher.
            ->default(fn (): ?int => static::unicoServico())
            ->helperText('Só os editores deste serviço podem alterar a pergunta. Os outros serviços podem usá-la nos seus temas.');
    }

    /**
     * Serviço a que pertence uma categoria ou um tema. Não muda depois de criado, para não
     * separar a categoria dos seus temas: para a ter noutro serviço, copia-se.
     */
    public static function dono(): Select
    {
        return static::make()
            ->label('Serviço')
            // As páginas do serviço e da categoria abrem o formulário já com o serviço escolhido.
            ->default(fn (): ?int => request()->integer('servico') ?: static::unicoServico())
            ->disabled(fn (Categoria|Tema|null $record): bool => $record?->servico_id !== null)
            ->live()
            ->afterStateUpdated(fn (Set $set) => $set('categorias', []))
            ->helperText(fn (Categoria|Tema|null $record): string => $record?->servico_id !== null
                ? 'Não se pode mudar. Para usar isto noutro serviço, copie-o a partir desse serviço.'
                : 'Só aparece neste serviço e só os editores dele o podem alterar.');
    }

    private static function unicoServico(): ?int
    {
        $servicos = static::utilizador()->servicos;

        return $servicos->count() === 1 ? $servicos->first()->id : null;
    }

    private static function utilizador(): User
    {
        return auth()->user();
    }
}
