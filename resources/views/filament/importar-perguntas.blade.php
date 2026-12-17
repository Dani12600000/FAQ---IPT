{{--
    Janela "Importar CSV" do backoffice: o que vai acontecer a cada linha do ficheiro, antes de
    gravar. As linhas com problemas aparecem primeiro, para se verem sem percorrer a lista toda.
--}}
@php
    use App\Services\ImportarPerguntas;

    $linhas = collect($analise['linhas'] ?? []);
    $comErro = $linhas->where('estado', ImportarPerguntas::ERRO);

    $grupos = [
        ['titulo' => 'Não vão ser importadas', 'linhas' => $comErro],
        ['titulo' => 'Vão ser importadas', 'linhas' => $linhas->whereIn('estado', [ImportarPerguntas::NOVA, ImportarPerguntas::LIGAR])],
        ['titulo' => 'Repetidas (não muda nada)', 'linhas' => $linhas->where('estado', ImportarPerguntas::REPETIDA)],
    ];

    $nomes = ['pergunta' => 'Pergunta', 'resposta' => 'Resposta', 'tema' => 'Tema', 'servico' => 'Serviço'];
@endphp

<div class="faq-importar" aria-live="polite">
    <style>
        .faq-importar { font-size: .875rem; line-height: 1.5; }
        .faq-importar .aviso { border-left: 4px solid #dc2626; padding: .5rem .75rem; margin: 1rem 0; background: rgba(220, 38, 38, .08); }
        .faq-importar h3 { font-weight: 600; margin: 1.25rem 0 .5rem; }
        .faq-importar .tabela { max-height: 20rem; overflow: auto; border: 1px solid rgba(128, 128, 128, .35); border-radius: .5rem; }
        .faq-importar table { width: 100%; border-collapse: collapse; }
        .faq-importar th, .faq-importar td { text-align: left; vertical-align: top; padding: .5rem .75rem; border-bottom: 1px solid rgba(128, 128, 128, .25); }
        .faq-importar th { font-weight: 600; }
        .faq-importar tr:last-child td { border-bottom: 0; }
        .faq-importar .secundario { opacity: .75; }
    </style>

    @if ($analise)
        @if ($analise['colunas'])
            <p>
                <strong>Colunas detetadas:</strong>
                {{ collect($analise['colunas'])->map(fn ($titulo, $coluna) => "{$nomes[$coluna]} = {$titulo}")->implode('; ') }}.
                @if ($analise['ignoradas'])
                    Não são usadas: {{ implode(', ', $analise['ignoradas']) }}.
                @endif
            </p>
        @endif

        @if ($analise['erro'])
            <p class="aviso" role="alert">{{ $analise['erro'] }}</p>
        @elseif ($comErro->isNotEmpty())
            <p class="aviso" role="alert">
                {{ $comErro->count() === 1 ? 'Há 1 linha com um problema.' : "Há {$comErro->count()} linhas com problemas." }}
                Pode corrigir o ficheiro e escolhê-lo outra vez, ou importar só as outras.
            </p>
        @endif

        @foreach ($grupos as $grupo)
            @continue($grupo['linhas']->isEmpty())

            <h3>{{ $grupo['titulo'] }} ({{ $grupo['linhas']->count() }})</h3>
            <div class="tabela" tabindex="0" role="region" aria-label="{{ $grupo['titulo'] }}">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Linha</th>
                            <th scope="col">Pergunta e resposta</th>
                            <th scope="col">Tema</th>
                            <th scope="col">O que acontece</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($grupo['linhas'] as $linha)
                            <tr>
                                <td>{{ $linha['numero'] }}</td>
                                <td>
                                    {{ $linha['pergunta'] ?: '—' }}
                                    {{-- A resposta do ficheiro só é usada nas perguntas novas. --}}
                                    @if ($linha['estado'] === ImportarPerguntas::NOVA)
                                        <div class="secundario">{{ Str::limit(App\Models\Pergunta::textoSemHtml($linha['resposta']), 120) }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $linha['tema']?->nome ?? ($linha['tema_texto'] ?: '—') }}
                                    @if ($linha['tema']?->servico)
                                        <div class="secundario">{{ $linha['tema']->servico->nome }}</div>
                                    @endif
                                </td>
                                <td>{{ $linha['mensagem'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif
</div>
