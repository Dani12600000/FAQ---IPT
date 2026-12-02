<x-layout :titulo="$servico->traduzir('nome')" :descricao="$servico->traduzir('descricao') ?: __('Perguntas frequentes sobre :assunto.', ['assunto' => $servico->traduzir('nome')])">
    <x-slot:topo>
        <x-breadcrumb :itens="[
            ['label' => $servico->traduzir('nome'), 'url' => null],
        ]" />

        <h1>{{ $servico->traduzir('nome') }}</h1>
        @if ($servico->traduzir('descricao'))
            <p class="introducao">{{ $servico->traduzir('descricao') }}</p>
        @endif
    </x-slot:topo>

    <section aria-labelledby="titulo-categorias">
        <h2 id="titulo-categorias">{{ __('Categorias') }}</h2>

        @if ($categorias->isEmpty())
            <p>{{ __('Este serviço ainda não tem categorias publicadas.') }}</p>
        @else
            <ul class="cartoes">
                @foreach ($categorias as $categoria)
                    <li>
                        <a class="cartao" href="{{ route('faq.categoria', [$servico->slug, $categoria->slug]) }}">
                            <span class="cartao-titulo">{{ $categoria->traduzir('nome') }}</span>
                            @if ($categoria->traduzir('descricao'))
                                <span class="cartao-texto">{{ $categoria->traduzir('descricao') }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($servico->temContactos())
        <section class="servico-contactos" aria-labelledby="titulo-contactos">
            <h2 id="titulo-contactos">{{ __('Contactos') }}</h2>
            <x-contactos-servico :servico="$servico" />
        </section>
    @endif
</x-layout>
