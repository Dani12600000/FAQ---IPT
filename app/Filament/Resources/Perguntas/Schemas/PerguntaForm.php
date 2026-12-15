<?php

namespace App\Filament\Resources\Perguntas\Schemas;

use App\Filament\Forms\CamposComSlug;
use App\Filament\Forms\CampoServicoResponsavel;
use App\Filament\Forms\SeccaoIngles;
use App\Models\Pergunta;
use App\Models\Tema;
// use App\Models\TipoPessoa; // VERSÃO 0
use App\Services\PerguntasSemelhantes;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
// use Filament\Forms\Components\Repeater; // VERSÃO 0
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PerguntaForm
{
    /**
     * Valor da opção "é uma pergunta nova" na lista de perguntas parecidas.
     */
    public const NOVA = 'nova';

    public static function configure(Schema $schema): Schema
    {
        [$pergunta, $slug] = CamposComSlug::make('pergunta', 'Pergunta');

        // Com outro texto, as sugestões são outras: volta a ser "uma pergunta nova".
        $pergunta->afterStateUpdated(fn (Set $set) => $set('pergunta_existente', self::NOVA));

        $usaExistente = fn (Get $get): bool => static::usaPerguntaExistente($get);

        return $schema
            ->components([
                $pergunta,
                static::perguntasParecidas(),
                $slug->hidden($usaExistente),
                RichEditor::make('resposta')
                    ->label('Resposta')
                    ->required()
                    ->toolbarButtons(SeccaoIngles::BOTOES_EDITOR)
                    ->hidden($usaExistente)
                    ->columnSpanFull(),
                SeccaoIngles::make([
                    TextInput::make('pergunta_en')
                        ->label('Pergunta em inglês')
                        ->maxLength(255),
                    SeccaoIngles::resposta(),
                ])
                    ->hidden($usaExistente),
                // VERSÃO 0: respostas por tipo de pessoa desativadas a pedido do Dr. Joaquim Pombo.
                // Para reativar, descomentar todos os blocos marcados com «VERSÃO 0».
                // Repeater::make('respostasPorTipo')
                //     ->label('Respostas por tipo de pessoa')
                //     ->helperText('Sem respostas específicas, a resposta geral acima é usada para todos.')
                //     ->relationship()
                //     ->schema([
                //         Select::make('tipo_pessoa_id')
                //             ->label('Tipo de pessoa')
                //             ->options(fn (): Collection => TipoPessoa::ativas()->orderBy('ordem')->orderBy('nome')->pluck('nome', 'id'))
                //             ->required()
                //             ->distinct()
                //             ->searchable()
                //             ->preload(),
                //         RichEditor::make('resposta')
                //             ->label('Resposta')
                //             ->required()
                //             ->toolbarButtons(SeccaoIngles::BOTOES_EDITOR)
                //             ->columnSpanFull(),
                //         SeccaoIngles::resposta()
                //             ->helperText('Opcional. Sem ela, o site em inglês mostra a resposta geral em inglês ou, se também não existir, esta em português.')
                //             ->visible(fn (): bool => in_array('en', config('faq.idiomas'), true)),
                //     ])
                //     ->defaultItems(0)
                //     ->addActionLabel('Adicionar tipo de pessoa')
                //     ->columns(2)
                //     ->columnSpanFull()
                //     ->hidden($usaExistente),
                CampoServicoResponsavel::make()
                    ->hidden($usaExistente),
                Select::make('temas')
                    ->label('Aparece nos temas')
                    // Só os temas que a pessoa gere. Ao gravar, o Filament só mexe nessas ligações: as que
                    // outros serviços fizeram mantêm-se.
                    ->relationship('temas', 'nome', fn (Builder $query) => $query->geridosPor(auth()->user())->with('servico'))
                    ->getOptionLabelFromRecordUsing(fn (Tema $record): string => $record->rotuloPara(auth()->user()))
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->helperText(fn (): ?string => auth()->user()->isAdmin() ? null
                        : 'Só aparecem os temas dos seus serviços. Se outros serviços também usarem a pergunta, continuam a usá-la.')
                    ->columnSpanFull()
                    ->hidden($usaExistente),
                // Só ao usar uma pergunta que já existe (ver CreatePergunta).
                Select::make('temas_destino')
                    ->label('Adicionar aos temas')
                    ->helperText('Temas dos seus serviços onde a pergunta escolhida vai passar a aparecer. A resposta continua a ser mantida pelo serviço responsável.')
                    ->options(fn (): Collection => Tema::query()->geridosPor(auth()->user())->with('servico')->orderBy('nome')->get()
                        ->mapWithKeys(fn (Tema $tema): array => [$tema->id => $tema->rotuloPara(auth()->user())]))
                    ->multiple()
                    ->searchable()
                    ->required()
                    ->visible($usaExistente)
                    ->columnSpanFull(),
                Toggle::make('publicada')
                    ->label('Publicada')
                    ->helperText('Uma pergunta por publicar fica guardada como rascunho e não aparece no site nem na API.')
                    ->hidden($usaExistente),
                DatePicker::make('rever_ate')
                    ->label('Rever até')
                    ->helperText('Opcional. A partir de 30 dias antes desta data, a resposta aparece no painel em "Respostas a rever".')
                    ->hidden($usaExistente),
            ]);
    }

    /**
     * Se a pessoa escolheu usar uma pergunta que já existe em vez de criar uma nova.
     */
    public static function usaPerguntaExistente(Get $get): bool
    {
        return is_numeric($get('pergunta_existente'));
    }

    /**
     * Ao criar, mostra as perguntas já existentes (de qualquer serviço) parecidas com a
     * que se está a escrever, com a resposta, para se poder usar uma delas.
     */
    private static function perguntasParecidas(): Section
    {
        return Section::make('Já existe uma pergunta parecida?')
            ->description('Estas perguntas já existem no FAQ. Se uma delas responde ao mesmo, use-a: a resposta fica escrita uma só vez e passa a aparecer também nos seus temas.')
            ->visible(fn (string $operation, Get $get): bool => $operation === 'create' && static::sugestoes($get('pergunta'))->isNotEmpty())
            ->schema([
                Radio::make('pergunta_existente')
                    ->hiddenLabel()
                    ->options(fn (Get $get): array => static::sugestoes($get('pergunta'))
                        ->mapWithKeys(fn (array $sugestao): array => [$sugestao['pergunta']->id => $sugestao['pergunta']->pergunta])
                        ->put(self::NOVA, 'Não, é uma pergunta nova')
                        ->all())
                    ->descriptions(fn (Get $get): array => static::sugestoes($get('pergunta'))
                        ->mapWithKeys(fn (array $sugestao): array => [$sugestao['pergunta']->id => static::descricao($sugestao)])
                        ->put(self::NOVA, 'Escreve a sua resposta e a pergunta fica a pertencer ao seu serviço.')
                        ->all())
                    ->default(self::NOVA)
                    ->required()
                    ->live(),
            ])
            ->columnSpanFull();
    }

    /**
     * @return Collection<int, array{pergunta: Pergunta, semelhanca: float}>
     */
    private static function sugestoes(?string $texto): Collection
    {
        return app(PerguntasSemelhantes::class)->para($texto);
    }

    /**
     * Serviço responsável, semelhança e início da resposta de uma sugestão.
     *
     * @param  array{pergunta: Pergunta, semelhanca: float}  $sugestao
     */
    private static function descricao(array $sugestao): HtmlString
    {
        $pergunta = $sugestao['pergunta'];

        $detalhes = collect([
            // Ver CreatePergunta::handleRecordCreation().
            $pergunta->servico?->nome ?? 'Sem serviço responsável (se a usar, passa a ser do seu serviço)',
            round($sugestao['semelhanca'] * 100).'% parecida',
            $pergunta->publicada ? null : 'rascunho',
        ])->filter()->implode(' · ');

        // e() escapa o texto, para o HTML só vir daqui.
        return new HtmlString('<strong>'.e($detalhes).'</strong><br>'.e(Str::limit($pergunta->resposta_texto, 400)));
    }
}
