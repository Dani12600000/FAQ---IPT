<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

/**
 * Campo de título (nome ou pergunta) seguido do slug gerado a partir dele.
 */
class CamposComSlug
{
    /**
     * @param  list<string>  $reservados  Slugs que não podem ser usados.
     * @param  bool  $porServico  O slug só tem de ser único dentro do serviço escolhido (categorias e temas).
     * @return array<TextInput>
     */
    public static function make(string $campo, string $label, array $reservados = [], bool $porServico = false): array
    {
        return [
            TextInput::make($campo)
                ->label($label)
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, string $operation, ?string $old, ?string $state): void {
                    // Só ao criar, para não mudar o endereço de uma página que já existe.
                    // Se a pessoa já mexeu no slug à mão, não lhe tocamos.
                    if ($operation !== 'create' || ($get('slug') ?? '') !== Str::slug($old ?? '')) {
                        return;
                    }

                    $set('slug', Str::slug($state ?? ''));
                }),

            TextInput::make('slug')
                ->label('Slug (endereço)')
                ->helperText('Parte do endereço da página. É gerado automaticamente e pode ser editado.')
                ->required()
                ->maxLength(255)
                ->alphaDash()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $porServico
                    ? $rule->where('servico_id', $get('servico_id'))
                    : $rule)
                ->notIn($reservados)
                ->validationMessages([
                    'unique' => $porServico ? 'Este serviço já tem outro registo com este endereço. Escolha outro.' : 'Este endereço já está a ser usado. Escolha outro.',
                    'not_in' => 'Este endereço está reservado pelo site. Escolha outro.',
                ]),
        ];
    }
}
