<?php

namespace App\Filament\Resources\TipoPessoas;

// VERSÃO 0: respostas por tipo de pessoa desativadas a pedido do Dr. Joaquim Pombo.
// Com a classe comentada, o Filament não a encontra e o menu «Conteúdo → Tipos de pessoa»
// desaparece do backoffice. Para reativar, tirar o /* e o */ (e os outros blocos «VERSÃO 0»).

/*
use App\Filament\Resources\TipoPessoas\Pages\CreateTipoPessoa;
use App\Filament\Resources\TipoPessoas\Pages\EditTipoPessoa;
use App\Filament\Resources\TipoPessoas\Pages\ListTipoPessoas;
use App\Filament\Resources\TipoPessoas\Schemas\TipoPessoaForm;
use App\Filament\Resources\TipoPessoas\Tables\TipoPessoasTable;
use App\Models\TipoPessoa;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TipoPessoaResource extends Resource
{
    protected static ?string $model = TipoPessoa::class;

    protected static ?string $modelLabel = 'tipo de pessoa';

    protected static ?string $pluralModelLabel = 'tipos de pessoa';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Conteúdo';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return TipoPessoaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TipoPessoasTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTipoPessoas::route('/'),
            'create' => CreateTipoPessoa::route('/create'),
            'edit' => EditTipoPessoa::route('/{record}/edit'),
        ];
    }
}
*/
