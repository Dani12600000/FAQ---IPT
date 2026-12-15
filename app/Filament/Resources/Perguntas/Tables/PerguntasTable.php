<?php

namespace App\Filament\Resources\Perguntas\Tables;

use App\Filament\Resources\Perguntas\Actions\CriarVersaoPropriaAction;
use App\Filament\Resources\Perguntas\Actions\RetirarDoServicoAction;
use App\Filament\Resources\Perguntas\Actions\VerRespostaAction;
use App\Filament\Tables\ListaVazia;
use App\Models\Pergunta;
use App\Models\Tema;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PerguntasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->emptyStateDescription(fn (): string => ListaVazia::ajuda(Pergunta::class, 'uma pergunta', 'Criar pergunta'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['servico', 'temas.servico']))
            ->columns([
                TextColumn::make('pergunta')
                    ->label('Pergunta')
                    ->description(fn (Pergunta $record): ?string => config('faq.versao_propria') && $record->origem ? "Versão própria de «{$record->origem->pergunta}»" : null)
                    ->searchable()
                    ->wrap()
                    // Largura mínima, para a pergunta não ficar espremida numa coluna estreita.
                    ->extraCellAttributes(['style' => 'min-width: 12rem']),
                TextColumn::make('servico.nome')
                    ->label('Responsável')
                    // Para se perceber porque tem o botão "No meu serviço" em vez de "Editar".
                    ->description(fn (Pergunta $record): ?string => auth()->user()->cannot('update', $record) ? 'De outro serviço' : null)
                    ->wrap()
                    ->placeholder('Sem responsável'),
                TextColumn::make('temas')
                    ->label('Temas')
                    // Só os temas que a pessoa gere: os dos outros serviços não lhe dizem nada.
                    ->state(fn (Pergunta $record): array => $record->temas
                        ->filter(fn (Tema $tema): bool => auth()->user()->can('view', $tema))
                        ->map(fn (Tema $tema): string => $tema->rotuloPara(auth()->user()))
                        ->values()
                        ->all())
                    ->badge()
                    ->wrap()
                    ->placeholder(fn (Pergunta $record): string => $record->temas->isEmpty() ? 'Sem tema' : 'Só noutros serviços'),
                IconColumn::make('traduzida')
                    ->label('Inglês')
                    ->tooltip('Pergunta e resposta escritas em inglês')
                    ->state(fn (Pergunta $record): bool => filled($record->pergunta_en) && filled($record->resposta_en))
                    ->boolean()
                    ->visible(fn (): bool => in_array('en', config('faq.idiomas'), true)),
                ToggleColumn::make('publicada')
                    ->label('Publicada')
                    // Uma pergunta de outro serviço aparece na lista, mas só o responsável a altera.
                    ->disabled(fn (Pergunta $record): bool => auth()->user()->cannot('update', $record)),
                TextColumn::make('updated_at')
                    ->label('Atualizada em')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('servico')
                    ->label('Responsável')
                    ->relationship('servico', 'nome')
                    ->preload(),
                SelectFilter::make('temas')
                    ->label('Tema')
                    ->relationship('temas', 'nome', fn (Builder $query): Builder => $query->geridosPor(auth()->user())->with('servico'))
                    ->getOptionLabelFromRecordUsing(fn (Tema $record): string => $record->rotuloPara(auth()->user()))
                    ->preload(),
                TernaryFilter::make('publicada')
                    ->label('Publicada'),
                Filter::make('sem_tema')
                    ->label('Sem tema')
                    ->query(fn (Builder $query): Builder => $query->doesntHave('temas')),
                Filter::make('sem_ingles')
                    ->label('Sem tradução em inglês')
                    ->query(fn (Builder $query): Builder => $query->where(fn (Builder $q) => $q->whereNull('pergunta_en')->orWhereNull('resposta_en')))
                    ->visible(fn (): bool => in_array('en', config('faq.idiomas'), true)),
            ])
            // Carregar na linha abre a edição ou, se a pergunta for de outro serviço, a resposta.
            ->recordAction(fn (Pergunta $record): ?string => auth()->user()->cannot('update', $record) ? 'verResposta' : null)
            ->recordActions([
                EditAction::make(),
                // Para as perguntas de outro serviço que aparecem no da pessoa.
                ActionGroup::make([
                    VerRespostaAction::make(),
                    CriarVersaoPropriaAction::make(),
                    RetirarDoServicoAction::make(),
                ])
                    ->label(fn (): string => auth()->user()->isAdmin() ? 'Mais ações' : 'No meu serviço')
                    ->icon(Heroicon::ChevronDown)
                    ->iconPosition('after')
                    ->link(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
