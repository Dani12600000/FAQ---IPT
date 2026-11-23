<?php

namespace App\Filament\Resources\TipoPessoas\Pages;

use App\Filament\Resources\TipoPessoas\TipoPessoaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTipoPessoa extends EditRecord
{
    protected static string $resource = TipoPessoaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
