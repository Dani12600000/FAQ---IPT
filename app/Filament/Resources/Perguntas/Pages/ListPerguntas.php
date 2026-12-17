<?php

namespace App\Filament\Resources\Perguntas\Pages;

use App\Filament\Resources\Perguntas\Actions\ImportarCsvAction;
use App\Filament\Resources\Perguntas\PerguntaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPerguntas extends ListRecords
{
    protected static string $resource = PerguntaResource::class;

    /**
     * Explica ao editor as perguntas de outros serviços. O administrador altera tudo
     * diretamente, por isso não precisa.
     */
    public function getSubheading(): ?string
    {
        if (auth()->user()->isAdmin() || auth()->user()->servicos->isEmpty()) {
            return null;
        }

        return 'Estão aqui as perguntas do seu serviço e as de outros serviços que usa nos seus temas. '
            .'Nas «De outro serviço», use o botão «No meu serviço»: o que fizer só muda no seu. Carregue numa pergunta para a abrir.';
    }

    protected function getHeaderActions(): array
    {
        return [
            ImportarCsvAction::make(),
            CreateAction::make(),
        ];
    }
}
