<?php

namespace App\Filament\Resources\Perguntas\Actions;

use App\Models\Pergunta;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

/**
 * Na lista, mostra a resposta de uma pergunta de outro serviço. A pessoa não a edita
 * diretamente, por isso sem este botão não tinha como a ler no backoffice.
 */
class VerRespostaAction
{
    public static function make(): Action
    {
        return Action::make('verResposta')
            ->label('Ver resposta')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->modalHeading('Ver resposta')
            ->modalDescription(fn (Pergunta $record): string => $record->servico
                ? "Esta pergunta é da responsabilidade de {$record->servico->nome}."
                    .(config('faq.versao_propria') ? ' Para ter outra resposta no seu serviço, use «No meu serviço» e depois «Criar versão própria».' : '')
                : 'Esta pergunta não tem serviço responsável. Só um administrador a pode alterar.')
            ->modalWidth('3xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Fechar')
            ->modalContent(fn (Pergunta $record): View => view('filament.pre-visualizacao-pergunta', [
                'pergunta' => $record->pergunta,
                'resposta' => Str::sanitizeHtml($record->resposta),
                'perguntaEn' => $record->pergunta_en ?? '',
                'respostaEn' => Str::sanitizeHtml($record->resposta_en ?? ''),
            ]))
            ->visible(fn (Pergunta $record): bool => auth()->user()->cannot('update', $record));
    }
}
