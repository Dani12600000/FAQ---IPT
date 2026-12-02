<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/**
 * Secção "Inglês" dos formulários: os campos com sufixo _en (nome_en, resposta_en...).
 * Todos são opcionais; o que ficar vazio aparece em português no site em inglês.
 */
class SeccaoIngles
{
    /**
     * Botões do editor de texto rico, iguais aos da resposta em português.
     */
    public const BOTOES_EDITOR = [
        ['bold', 'italic', 'link'],
        ['h2', 'h3'],
        ['bulletList', 'orderedList'],
        ['undo', 'redo'],
    ];

    /**
     * @param  array<Field>  $campos
     */
    public static function make(array $campos): Section
    {
        return Section::make('Inglês')
            ->description('Opcional. O que ficar vazio aparece em português no site em inglês.')
            ->icon(Heroicon::OutlinedLanguage)
            ->collapsible()
            ->columnSpanFull()
            ->schema($campos)
            // Sem inglês ligado (FAQ_INGLES=false), a secção não aparece.
            ->visible(fn (): bool => in_array('en', config('faq.idiomas'), true));
    }

    public static function nome(): TextInput
    {
        return TextInput::make('nome_en')
            ->label('Nome em inglês')
            ->maxLength(255);
    }

    public static function descricao(): Textarea
    {
        return Textarea::make('descricao_en')
            ->label('Descrição em inglês')
            ->rows(3);
    }

    public static function resposta(): RichEditor
    {
        return RichEditor::make('resposta_en')
            ->label('Resposta em inglês')
            ->toolbarButtons(self::BOTOES_EDITOR)
            ->columnSpanFull();
    }
}
