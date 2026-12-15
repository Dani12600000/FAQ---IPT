<?php

namespace App\Filament\Widgets;

use App\Enums\MotivoAvaliacao;
use App\Filament\Resources\Perguntas\PerguntaResource;
use App\Models\Avaliacao;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * O que disseram as pessoas a quem uma resposta não foi útil.
 */
class SugestoesPorTratar extends TableWidget
{
    // Logo a seguir às "Perguntas menos úteis", porque explica o porquê.
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Sugestões para melhorar respostas')
            ->description('O que escreveram as pessoas que responderam «Não» a «Esta resposta foi útil?». São anónimas, por isso não dá para lhes responder. Carregue numa linha para abrir a pergunta e corrigi-la; depois marque a sugestão como tratada, para sair da lista.')
            // Um editor só vê as das perguntas do seu serviço (as que pode alterar).
            ->query(fn (): Builder => Avaliacao::query()
                ->comSugestaoPorTratar()
                ->whereHas('pergunta', fn (Builder $query): Builder => $query->geridosPor(auth()->user()))
                ->with('pergunta'))
            ->defaultSort('created_at', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Não há sugestões por tratar')
            ->emptyStateDescription('Quando alguém disser o que falta numa resposta, aparece aqui.')
            ->recordUrl(fn (Avaliacao $record): string => PerguntaResource::getUrl('edit', ['record' => $record->pergunta]))
            ->columns([
                TextColumn::make('pergunta.pergunta')
                    ->label('Pergunta')
                    ->wrap(),
                TextColumn::make('motivo')
                    ->label('Motivo')
                    ->badge()
                    ->color('warning')
                    ->placeholder('Não indicado'),
                TextColumn::make('comentario')
                    ->label('Sugestão')
                    ->wrap()
                    ->placeholder('Não escreveu nada'),
                TextColumn::make('created_at')
                    ->label('Data')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('motivo')
                    ->label('Motivo')
                    ->options(MotivoAvaliacao::class),
            ])
            ->recordActions([
                Action::make('tratada')
                    ->label('Marcar como tratada')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->action(function (Avaliacao $record): void {
                        $record->update(['tratada_em' => now()]);

                        Notification::make()->success()->title('Sugestão marcada como tratada')->send();
                    }),
            ]);
    }
}
