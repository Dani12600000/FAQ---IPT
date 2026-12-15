<?php

namespace App\Filament\Resources\Categorias\Tables;

use App\Filament\Tables\ListaVazia;
use App\Models\Categoria;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CategoriasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->emptyStateDescription(fn (): string => ListaVazia::ajuda(Categoria::class, 'uma categoria', 'Criar categoria'))
            ->columns([
                TextColumn::make('nome')
                    ->label('Nome')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('servico.nome')
                    ->label('Serviço')
                    ->placeholder('Sem serviço')
                    ->wrap()
                    // Quem só gere um serviço não precisa desta coluna.
                    ->visible(fn (): bool => auth()->user()->isAdmin() || auth()->user()->servicos->count() > 1),
                TextColumn::make('temas_count')
                    ->label('Temas')
                    ->counts('temas'),
                ToggleColumn::make('ativo')
                    ->label('Ativa'),
                TextColumn::make('updated_at')
                    ->label('Atualizada em')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('servico')
                    ->label('Serviço')
                    ->relationship('servico', 'nome')
                    ->preload(),
                TernaryFilter::make('ativo')
                    ->label('Ativa'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
