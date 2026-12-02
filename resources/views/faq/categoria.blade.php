<x-layout :titulo="$categoria->traduzir('nome').' — '.$servico->traduzir('nome')" :descricao="$categoria->traduzir('descricao') ?: __('Perguntas frequentes sobre :assunto.', ['assunto' => $categoria->traduzir('nome')])">
    <x-slot:topo>
        <x-breadcrumb :itens="[
            ['label' => $servico->traduzir('nome'), 'url' => route('faq.servico', $servico->slug)],
            ['label' => $categoria->traduzir('nome'), 'url' => null],
        ]" />

        <h1>{{ $categoria->traduzir('nome') }}</h1>
        @if ($categoria->traduzir('descricao'))
            <p class="introducao">{{ $categoria->traduzir('descricao') }}</p>
        @endif
    </x-slot:topo>

    <section aria-labelledby="titulo-temas">
        <h2 id="titulo-temas">{{ __('Temas') }}</h2>

        @if ($temas->isEmpty())
            <p>{{ __('Esta categoria ainda não tem temas publicados.') }}</p>
        @else
            <ul class="cartoes">
                @foreach ($temas as $tema)
                    <li>
                        <a class="cartao" href="{{ route('faq.tema', [$servico->slug, $categoria->slug, $tema->slug]) }}">
                            <span class="cartao-titulo">{{ $tema->traduzir('nome') }}</span>
                            @if ($tema->traduzir('descricao'))
                                <span class="cartao-texto">{{ $tema->traduzir('descricao') }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layout>
