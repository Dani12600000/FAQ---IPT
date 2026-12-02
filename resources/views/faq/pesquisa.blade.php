<x-layout :titulo="$termo !== '' ? __('Pesquisa').': '.$termo : __('Pesquisa')">
    <x-slot:topo>
        <x-breadcrumb :itens="[
            ['label' => __('Pesquisa'), 'url' => null],
        ]" />

        <h1>{{ __('Pesquisa') }}</h1>
    </x-slot:topo>

    <x-pesquisa :termo="$termo">
        {{-- Este bloco é também devolvido sozinho à pesquisa enquanto se escreve. --}}
        @fragment('resultados')
            <div data-total="{{ $resultados->count() }}">
                @if ($termo === '')
                    <p>{{ __('Escreva o que procura na caixa acima.') }}</p>
                @elseif (mb_strlen($termo) < $minimo)
                    <p>{{ __('Escreva pelo menos :minimo caracteres.', ['minimo' => $minimo]) }}</p>
                @elseif ($resultados->isEmpty())
                    <p>{{ __('Não encontrámos perguntas com «:termo». Experimente outras palavras ou', ['termo' => $termo]) }} <a href="{{ route('faq.inicio') }}">{{ __('escolha um serviço') }}</a>.</p>
                @else
                    <p class="contagem">
                        {{ trans_choice('{1} 1 resultado para «:termo»|[2,*] :total resultados para «:termo»', $resultados->count(), ['total' => $resultados->count(), 'termo' => $termo]) }}
                    </p>
                    <ul class="lista-resultados">
                        @foreach ($resultados as $pergunta)
                            <li>
                                <a class="resultado" href="{{ route('faq.canonica', $pergunta->slug) }}">
                                    <span class="resultado-titulo">{{ $pergunta->traduzir('pergunta') }}</span>
                                    <span class="resultado-texto">{{ Str::limit($pergunta->respostaTexto($tipoPessoa), 160) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endfragment
    </x-pesquisa>
</x-layout>
