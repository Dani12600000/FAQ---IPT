<?php

namespace App\Filament\Resources\Categorias\RelationManagers;

use App\Filament\Actions\CopiarDeOutroServicoAction;
use App\Filament\Resources\Temas\TemaResource;
use App\Models\Tema;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TemasRelationManager extends RelationManager
{
    protected static string $relationship = 'temas';

    protected static ?string $title = 'Temas desta categoria';

    protected static ?string $modelLabel = 'tema';

    protected static ?string $pluralModelLabel = 'temas';

    public function table(Table $table): Table
    {
        return $table
            ->description('Para mudar a ordem dos temas nesta categoria, carregue no botão "Reordenar registos" (as setas) e arraste as linhas.')
            ->emptyStateDescription('Crie o primeiro tema, adicione um que já exista neste serviço ou copie um de outro, nos botões em cima.')
            ->recordTitleAttribute('nome')
            ->reorderable('ordem')
            ->recordUrl(fn (Tema $record): string => TemaResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('nome')
                    ->label('Nome')
                    ->wrap(),
                TextColumn::make('perguntas_count')
                    ->label('Perguntas')
                    ->counts('perguntas'),
                IconColumn::make('ativo')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->headerActions([
                Action::make('criarTema')
                    ->label('Criar tema')
                    ->url(fn (): string => TemaResource::getUrl('create', [
                        'servico' => $this->getOwnerRecord()->servico_id,
                        'categoria' => $this->getOwnerRecord()->id,
                    ])),
                AttachAction::make()
                    ->label('Adicionar tema')
                    ->color('gray')
                    // Os temas são de um só serviço: só se escolhe entre os do serviço desta categoria.
                    ->recordSelectOptionsQuery(fn (Builder $query): Builder => $query->where('temas.servico_id', $this->getOwnerRecord()->servico_id))
                    ->multiple()
                    ->preloadRecordSelect(),
                CopiarDeOutroServicoAction::tema(fn () => $this->getOwnerRecord()),
            ])
            ->recordActions([
                EditAction::make()
                    ->url(fn (Tema $record): string => TemaResource::getUrl('edit', ['record' => $record])),
                DetachAction::make()
                    ->label('Retirar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->label('Retirar selecionados'),
                ]),
            ]);
    }
}
