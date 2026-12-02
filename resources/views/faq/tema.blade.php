@use('App\Support\Idioma')
<x-layout :titulo="$tema->traduzir('nome').' — '.$categoria->traduzir('nome')" :descricao="$tema->traduzir('descricao') ?: __('Perguntas frequentes sobre :assunto.', ['assunto' => $tema->traduzir('nome')])">
    <x-slot:head>
        @if ($perguntas->isNotEmpty())
            <x-faq-json-ld :perguntas="$perguntas" :tipo="$tipoPessoa" />
        @endif
    </x-slot:head>

    <x-slot:topo>
        <x-breadcrumb :itens="[
            ['label' => $servico->traduzir('nome'), 'url' => route('faq.servico', $servico->slug)],
            ['label' => $categoria->traduzir('nome'), 'url' => route('faq.categoria', [$servico->slug, $categoria->slug])],
            ['label' => $tema->traduzir('nome'), 'url' => null],
        ]" />

        <h1>{{ $tema->traduzir('nome') }}</h1>
        @if ($tema->traduzir('descricao'))
            <p class="introducao">{{ $tema->traduzir('descricao') }}</p>
        @endif
    </x-slot:topo>

    @if ($perguntas->isEmpty())
        <p>{{ __('Este tema ainda não tem perguntas publicadas.') }}</p>
    @else
        {{-- Acordeão com <details>: abre e fecha com teclado e leitor de ecrã sem JavaScript. --}}
        <div class="acordeao">
            @foreach ($perguntas as $pergunta)
                @php($idiomaDaResposta = $pergunta->idiomaDaResposta($tipoPessoa))
                <details>
                    <summary @if (! $pergunta->temTraducao('pergunta')) lang="{{ Idioma::codigoHtml(Idioma::principal()) }}" @endif>{{ $pergunta->traduzir('pergunta') }}</summary>
                    <div class="acordeao-corpo">
                        @if ($idiomaDaResposta !== Idioma::atual())
                            <p class="sem-traducao">{{ __('Esta resposta ainda não está disponível nesta língua. Mostramos a versão em português.') }}</p>
                        @endif
                        <div class="resposta" @if ($idiomaDaResposta !== Idioma::atual()) lang="{{ Idioma::codigoHtml($idiomaDaResposta) }}" @endif>
                            {!! $pergunta->respostaSegura($tipoPessoa) !!}
                        </div>
                        <p class="ligacao-pergunta">
                            <a href="{{ route('faq.pergunta', [$servico->slug, $categoria->slug, $tema->slug, $pergunta->slug]) }}">
                                {{ __('Abrir esta pergunta numa página própria') }}<span class="so-leitor">: {{ $pergunta->traduzir('pergunta') }}</span>
                            </a>
                        </p>
                    </div>
                </details>
            @endforeach
        </div>
    @endif
</x-layout>
