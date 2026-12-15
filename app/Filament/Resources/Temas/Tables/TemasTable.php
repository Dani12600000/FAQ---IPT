<?php

namespace App\Filament\Resources\Temas\Tables;

use App\Filament\Tables\ListaVazia;
use App\Models\Tema;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TemasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->emptyStateDescription(fn (): string => ListaVazia::ajuda(Tema::class, 'um tema', 'Criar tema'))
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
                TextColumn::make('categorias.nome')
                    ->label('Categorias')
                    ->badge()
                    ->wrap(),
                TextColumn::make('perguntas_count')
                    ->label('Perguntas')
                    ->counts('perguntas'),
                ToggleColumn::make('ativo')
                    ->label('Ativo'),
                TextColumn::make('updated_at')
                    ->label('Atualizado em')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('servico')
                    ->label('Serviço')
                    ->relationship('servico', 'nome')
                    ->preload(),
                SelectFilter::make('categorias')
                    ->label('Categoria')
                    ->relationship('categorias', 'nome', fn (Builder $query): Builder => $query->geridosPor(auth()->user()))
                    ->preload(),
                TernaryFilter::make('ativo')
                    ->label('Ativo'),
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
