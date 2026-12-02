<?php

namespace App\Filament\Resources\TipoPessoas\Schemas;

use App\Filament\Forms\CamposComSlug;
use App\Filament\Forms\SeccaoIngles;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TipoPessoaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...CamposComSlug::make('nome', 'Nome'),
                SeccaoIngles::make([SeccaoIngles::nome()]),
                TextInput::make('ordem')
                    ->label('Ordem')
                    ->numeric()
                    ->integer()
                    ->default(0)
                    ->helperText('Ordem em que aparece no seletor do site.'),
                Toggle::make('ativo')
                    ->label('Ativo')
                    ->helperText('Um tipo inativo deixa de aparecer no seletor do site.')
                    ->default(true),
            ]);
    }
}
