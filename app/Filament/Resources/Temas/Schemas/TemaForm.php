<?php

namespace App\Filament\Resources\Temas\Schemas;

use App\Filament\Forms\CamposComSlug;
use App\Filament\Forms\CampoServicoResponsavel;
use App\Filament\Forms\SeccaoIngles;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TemaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...CamposComSlug::make('nome', 'Nome', porServico: true),
                Textarea::make('descricao')
                    ->label('Descrição')
                    ->rows(3)
                    ->columnSpanFull(),
                SeccaoIngles::make([SeccaoIngles::nome(), SeccaoIngles::descricao()]),
                CampoServicoResponsavel::dono(),
                Select::make('categorias')
                    ->label('Aparece nas categorias')
                    ->relationship('categorias', 'nome', fn (Builder $query, Get $get) => $query->where('categorias.servico_id', $get('servico_id')))
                    ->multiple()
                    ->preload()
                    // Na página de uma categoria, "Criar tema" já a traz escolhida.
                    ->default(fn (): array => array_filter([request()->integer('categoria')]))
                    ->helperText('Categorias do mesmo serviço. Sem nenhuma, o tema não aparece no site.')
                    ->columnSpanFull(),
                Toggle::make('ativo')
                    ->label('Ativo')
                    ->helperText('Um tema inativo não aparece no site nem na API.')
                    ->default(true),
            ]);
    }
}
