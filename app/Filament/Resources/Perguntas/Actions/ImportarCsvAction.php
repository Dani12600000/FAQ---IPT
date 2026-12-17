<?php

namespace App\Filament\Resources\Perguntas\Actions;

use App\Models\Pergunta;
use App\Services\ImportarPerguntas;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Criar várias perguntas de uma vez, a partir de um ficheiro CSV (ver App\Services\ImportarPerguntas).
 *
 * O Filament tem um ImportAction, mas obriga a ter uma fila de trabalhos a correr no servidor
 * e não mostra o que vai acontecer a cada linha antes de gravar.
 */
class ImportarCsvAction
{
    public static function make(): Action
    {
        return Action::make('importarCsv')
            ->label('Importar CSV')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn (): bool => auth()->user()->can('create', Pergunta::class))
            ->modalHeading('Importar perguntas de um ficheiro CSV')
            ->modalDescription('Cada linha do ficheiro tem uma pergunta, a resposta e o tema. As colunas são detetadas automaticamente. Depois de escolher o ficheiro, vê aqui o que vai acontecer a cada linha. Nada é gravado até carregar em «Importar».')
            ->modalWidth('5xl')
            ->modalSubmitActionLabel('Importar')
            ->schema([
                FileUpload::make('ficheiro')
                    ->label('Ficheiro CSV')
                    ->helperText('No Excel: «Guardar como» e escolher «CSV UTF-8». Se dois serviços tiverem um tema com o mesmo nome, acrescente a coluna «Serviço».')
                    ->required()
                    // O ficheiro só serve para ler as perguntas: não fica guardado. 2 MB é o limite de envio do PHP por omissão.
                    ->storeFiles(false)
                    ->maxSize(2048)
                    // Cada sistema dá um tipo diferente aos CSV; com respostas em HTML, o tipo detetado é text/html.
                    ->acceptedFileTypes(['text/csv', 'text/x-csv', 'application/csv', 'application/x-csv', 'text/comma-separated-values', 'text/plain', 'text/html', 'application/vnd.ms-excel'])
                    ->validationMessages(['mimetypes' => 'Este ficheiro não é um CSV. No Excel, use «Guardar como» e escolha «CSV UTF-8».'])
                    ->live(),
                View::make('filament.importar-perguntas')
                    ->viewData(fn (Get $get): array => ['analise' => static::analisar($get('ficheiro'))]),
            ])
            ->action(function (array $data, Action $action): void {
                $resultado = app(ImportarPerguntas::class)->importar(static::conteudo($data['ficheiro']), auth()->user());

                if ($resultado['criadas'] + $resultado['ligadas'] === 0) {
                    Notification::make()
                        ->warning()
                        ->title('Nada foi importado')
                        ->body('Nenhuma linha do ficheiro tem uma pergunta para acrescentar. Veja os avisos, corrija o ficheiro e escolha-o outra vez.')
                        ->send();

                    // Deixa a janela aberta, com os avisos à vista.
                    $action->halt();
                }

                static::avisar($resultado);
            });
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function analisar(mixed $ficheiro): ?array
    {
        $conteudo = static::conteudo($ficheiro);

        return $conteudo === null ? null : app(ImportarPerguntas::class)->analisar($conteudo, auth()->user());
    }

    private static function conteudo(mixed $ficheiro): ?string
    {
        $ficheiro = is_array($ficheiro) ? Arr::first($ficheiro) : $ficheiro;

        return $ficheiro instanceof TemporaryUploadedFile ? $ficheiro->get() : null;
    }

    /**
     * @param  array{criadas: int, ligadas: int, por_importar: list<int>, erro: ?string}  $resultado
     */
    private static function avisar(array $resultado): void
    {
        $porImportar = $resultado['por_importar'];

        $texto = array_filter([
            $resultado['criadas'] > 0 ? "Perguntas novas, em rascunho: {$resultado['criadas']}. Reveja-as e publique-as para aparecerem no site." : null,
            $resultado['ligadas'] > 0 ? "Perguntas que já existiam, agora também noutro tema: {$resultado['ligadas']}." : null,
            $porImportar !== [] ? 'Linhas por importar: '.implode(', ', $porImportar).'.' : null,
        ]);

        Notification::make()
            ->title('Importação concluída')
            ->body(implode(' ', $texto))
            ->status($porImportar === [] ? 'success' : 'warning')
            // Com linhas por importar, fica no ecrã até ser fechada, para dar tempo de as apontar.
            ->when($porImportar !== [], fn (Notification $aviso) => $aviso->persistent())
            ->send();
    }
}
