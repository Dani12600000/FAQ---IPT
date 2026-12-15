<?php

namespace App\Filament\Resources\Perguntas\Actions;

use App\Models\Pergunta;
use App\Models\Servico;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Tira uma pergunta de outro serviço dos temas do serviço da pessoa. Só mexe nas ligações:
 * a pergunta e os outros serviços ficam iguais (ver Pergunta::retirarDe()).
 */
class RetirarDoServicoAction
{
    public static function make(): Action
    {
        return Action::make('retirarDoServico')
            ->label('Retirar do meu serviço')
            ->icon(Heroicon::OutlinedMinusCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Retirar do seu serviço?')
            ->modalDescription('A pergunta deixa de aparecer nos temas do seu serviço. Nos outros serviços fica tudo igual. Para a voltar a pôr, abra o tema e use «Adicionar pergunta».')
            ->modalSubmitActionLabel('Retirar')
            // Só se pede o serviço quando há mais do que um possível.
            ->schema(fn (Pergunta $record): array => $record->servicosQueAUsam(auth()->user())->count() > 1 ? [
                Select::make('servico_id')
                    ->label('De que serviço?')
                    ->options($record->servicosQueAUsam(auth()->user())->pluck('nome', 'id'))
                    ->required(),
            ] : [])
            // O administrador altera os temas diretamente.
            ->visible(fn (Pergunta $record): bool => ! auth()->user()->isAdmin() && $record->servicosQueAUsam(auth()->user())->isNotEmpty())
            ->action(function (Pergunta $record, array $data): void {
                $servicos = $record->servicosQueAUsam(auth()->user());
                /** @var Servico $servico */
                $servico = $servicos->firstWhere('id', $data['servico_id'] ?? null) ?? $servicos->sole();
                $record->retirarDe($servico);

                Notification::make()
                    ->success()
                    ->title("Pergunta retirada de {$servico->nome}")
                    ->body('Nos outros serviços continua igual.')
                    ->send();
            });
    }
}
