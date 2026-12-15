<?php

namespace App\Filament\Resources\Servicos\RelationManagers;

use App\Filament\Actions\CopiarDeOutroServicoAction;
use App\Filament\Resources\Categorias\CategoriaResource;
use App\Models\Categoria;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriasRelationManager extends RelationManager
{
    protected static string $relationship = 'categorias';

    protected static ?string $title = 'Categorias deste serviço';

    protected static ?string $modelLabel = 'categoria';

    protected static ?string $pluralModelLabel = 'categorias';

    public function table(Table $table): Table
    {
        return $table
            ->description('Para mudar a ordem das categorias, carregue no botão "Reordenar registos" (as setas) e arraste as linhas. Para uma categoria deixar de aparecer no site, abra-a e desligue "Ativa".')
            ->emptyStateDescription('Crie a primeira categoria ou copie uma de outro serviço, nos botões em cima.')
            ->recordTitleAttribute('nome')
            ->reorderable('ordem')
            ->recordUrl(fn (Categoria $record): string => CategoriaResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('nome')
                    ->label('Nome')
                    ->wrap(),
                TextColumn::make('temas_count')
                    ->label('Temas')
                    ->counts('temas'),
                IconColumn::make('ativo')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->headerActions([
                Action::make('criarCategoria')
                    ->label('Criar categoria')
                    ->url(fn (): string => CategoriaResource::getUrl('create', ['servico' => $this->getOwnerRecord()->id])),
                CopiarDeOutroServicoAction::categoria(fn () => $this->getOwnerRecord()),
            ])
            ->recordActions([
                EditAction::make()
                    ->url(fn (Categoria $record): string => CategoriaResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
