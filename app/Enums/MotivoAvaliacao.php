<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * O que falhou numa resposta que não foi útil. Para acrescentar um motivo, basta juntar
 * um caso aqui e a tradução do texto em lang/en.json.
 */
enum MotivoAvaliacao: string implements HasLabel
{
    case NaoResponde = 'nao_responde';
    case Incompleta = 'incompleta';
    case Confusa = 'confusa';
    case Desatualizada = 'desatualizada';
    case Outro = 'outro';

    public function getLabel(): string
    {
        return match ($this) {
            self::NaoResponde => __('Não responde à minha dúvida'),
            self::Incompleta => __('Falta informação'),
            self::Confusa => __('É difícil de perceber'),
            self::Desatualizada => __('Está desatualizada'),
            self::Outro => __('Outro motivo'),
        };
    }
}
