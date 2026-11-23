<?php

namespace App\Filament\Resources\TipoPessoas\Pages;

use App\Filament\Resources\TipoPessoas\TipoPessoaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTipoPessoas extends ListRecords
{
    protected static string $resource = TipoPessoaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
