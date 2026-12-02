{{--
    Página de uma pergunta. Usada com caminho (/{servico}/{categoria}/{tema}/{pergunta})
    e sem caminho (/p/{pergunta}, o URL canónico). Em ambos os casos o canonical aponta para /p/
    (com ?lang=en na versão em inglês).
--}}
@use('App\Support\Idioma')
@php
    $urlDaPergunta = fn (array $c) => route('faq.pergunta', [$c['servico']->slug, $c['categoria']->slug, $c['tema']->slug, $pergunta->slug]);
    $titulo = $pergunta->traduzir('pergunta');
    $idiomaDaResposta = $pergunta->idiomaDaResposta($tipoPessoa);
    $semTraducao = $idiomaDaResposta !== Idioma::atual();
    $codigoPrincipal = Idioma::codigoHtml(Idioma::principal());
@endphp

<x-layout
    :titulo="$titulo"
    :descricao="Str::limit($pergunta->respostaTexto($tipoPessoa), 155)"
    :canonico="route('faq.canonica', [$pergunta->slug, ...Idioma::parametros()])"
>
    <x-slot:head>
        <script src="{{ asset('js/avaliacao.js') }}" defer></script>
        <x-faq-json-ld :perguntas="collect([$pergunta])" :tipo="$tipoPessoa" />
    </x-slot:head>

    <x-slot:topo>
        @if ($caminho)
            <x-breadcrumb :itens="[
                ['label' => $caminho['servico']->traduzir('nome'), 'url' => route('faq.servico', $caminho['servico']->slug)],
                ['label' => $caminho['categoria']->traduzir('nome'), 'url' => route('faq.categoria', [$caminho['servico']->slug, $caminho['categoria']->slug])],
                ['label' => $caminho['tema']->traduzir('nome'), 'url' => route('faq.tema', [$caminho['servico']->slug, $caminho['categoria']->slug, $caminho['tema']->slug])],
                ['label' => $titulo, 'url' => null],
            ]" />
        @else
            <x-breadcrumb :itens="[
                ['label' => $titulo, 'url' => null],
            ]" />
        @endif

        {{-- O título fica na faixa de topo; o id liga-o ao <article> com aria-labelledby. --}}
        <h1 id="titulo-pergunta" @if (! $pergunta->temTraducao('pergunta')) lang="{{ $codigoPrincipal }}" @endif>{{ $titulo }}</h1>
    </x-slot:topo>

    <div class="pergunta-grelha">
        <div>
            <article class="pergunta" aria-labelledby="titulo-pergunta">
                {{-- Sem tradução, mostra-se o português e o texto fica marcado com lang, para o leitor de ecrã o ler com a pronúncia certa. --}}
                @if ($semTraducao)
                    <p class="sem-traducao">{{ __('Esta resposta ainda não está disponível nesta língua. Mostramos a versão em português.') }}</p>
                @endif

                <div class="resposta" @if ($semTraducao) lang="{{ Idioma::codigoHtml($idiomaDaResposta) }}" @endif>
                    {!! $pergunta->respostaSegura($tipoPessoa) !!}
                </div>

                @if ($pergunta->ultimaVersao)
                    <p class="pergunta-atualizada">
                        {{ __('Atualizado em') }}
                        <time datetime="{{ $pergunta->ultimaVersao->created_at->toDateString() }}">{{ $pergunta->ultimaVersao->created_at->format('d/m/Y') }}</time>
                    </p>
                @endif
            </article>

            <x-avaliacao :pergunta="$pergunta" :servico="$servicoContactos" />
        </div>

        @if ($outrosCaminhos->isNotEmpty())
            <aside class="tambem" aria-labelledby="titulo-tambem">
                <h2 id="titulo-tambem">{{ $caminho ? __('Também aparece em') : __('Aparece em') }}</h2>
                <ul>
                    @foreach ($outrosCaminhos as $c)
                        <li>
                            <a href="{{ $urlDaPergunta($c) }}">
                                <span class="tambem-caminho">
                                    {{ $c['servico']->traduzir('nome') }} <span aria-hidden="true">›</span><span class="so-leitor">,</span>
                                    {{ $c['categoria']->traduzir('nome') }} <span aria-hidden="true">›</span><span class="so-leitor">,</span>
                                </span>
                                <span class="tambem-tema">{{ $c['tema']->traduzir('nome') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>
</x-layout>
