<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Categorias\CategoriaResource;
use App\Filament\Resources\Temas\TemaResource;
use App\Models\Categoria;
use App\Models\Servico;
use App\Models\Tema;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

/**
 * Aproveitar uma categoria ou um tema de outro serviço como ponto de partida
 * (ver Categoria::copiarPara() e Tema::copiarPara()).
 */
class CopiarDeOutroServicoAction
{
    /**
     * @param  Closure(): Servico  $servico  Serviço que fica com a cópia.
     */
    public static function categoria(Closure $servico): Action
    {
        return static::base('copiarCategoria', 'Copiar categoria de outro serviço')
            ->modalDescription('Fica uma cópia da categoria e dos seus temas neste serviço, para mudar à vontade. O outro serviço não muda. As perguntas não são copiadas: são as mesmas nos dois.')
            ->schema([
                Select::make('categoria_id')
                    ->label('Categoria a copiar')
                    ->options(fn (): array => Categoria::with('servico')
                        ->whereNotNull('servico_id')
                        ->where('servico_id', '!=', $servico()->id)
                        ->orderBy('nome')
                        ->get()
                        ->mapWithKeys(fn (Categoria $categoria): array => [$categoria->id => "{$categoria->nome} ({$categoria->servico->nome})"])
                        ->all())
                    ->searchable()
                    ->required(),
            ])
            ->action(function (array $data, Component $livewire) use ($servico): void {
                $copia = Categoria::findOrFail($data['categoria_id'])->copiarPara($servico());

                static::avisar();
                $livewire->redirect(CategoriaResource::getUrl('edit', ['record' => $copia]));
            });
    }

    /**
     * @param  Closure(): Categoria  $categoria  Categoria onde a cópia do tema vai aparecer.
     */
    public static function tema(Closure $categoria): Action
    {
        return static::base('copiarTema', 'Copiar tema de outro serviço')
            ->modalDescription('Fica uma cópia do tema nesta categoria, para mudar à vontade. O outro serviço não muda. As perguntas não são copiadas: são as mesmas nos dois.')
            // Uma categoria sem serviço (o serviço foi apagado) não tem para onde copiar.
            ->visible(fn (): bool => $categoria()->servico !== null)
            ->schema([
                Select::make('tema_id')
                    ->label('Tema a copiar')
                    ->options(fn (): array => Tema::with('servico')
                        ->whereNotNull('servico_id')
                        ->where('servico_id', '!=', $categoria()->servico_id)
                        ->orderBy('nome')
                        ->get()
                        ->mapWithKeys(fn (Tema $tema): array => [$tema->id => "{$tema->nome} ({$tema->servico->nome})"])
                        ->all())
                    ->searchable()
                    ->required(),
            ])
            ->action(function (array $data, Component $livewire) use ($categoria): void {
                $copia = Tema::findOrFail($data['tema_id'])->copiarPara($categoria()->servico);
                $categoria()->temas()->attach($copia);

                static::avisar();
                $livewire->redirect(TemaResource::getUrl('edit', ['record' => $copia]));
            });
    }

    private static function base(string $nome, string $label): Action
    {
        return Action::make($nome)
            ->label($label)
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('gray')
            ->modalHeading($label)
            ->modalWidth('lg')
            ->modalSubmitActionLabel('Copiar');
    }

    private static function avisar(): void
    {
        Notification::make()
            ->success()
            ->title('Cópia criada')
            ->body('Já pode alterar o que quiser. O outro serviço não mudou.')
            ->send();
    }
}
