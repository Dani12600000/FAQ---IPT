{{--
    Layout de todas as páginas públicas.

    - $topo (slot opcional): faixa no topo da página com o caminho, o título e a introdução.
    - $destaque: mostra essa faixa com a cor principal (usado na página inicial).

    Os textos fixos passam por __(): em português aparecem tal como estão escritos aqui;
    em inglês vêm de lang/en.json.
--}}
@use('App\Support\Idioma')
@props([
    'titulo',
    'descricao' => null,
    'canonico' => null,
    'destaque' => false,
])
<!DOCTYPE html>
<html lang="{{ Idioma::codigoHtml() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Cor da barra do browser no telemóvel: a mesma do cabeçalho (--cor-primaria-escura em site.css). --}}
    <meta name="theme-color" content="#083a50">
    <title>{{ $titulo }} — {{ __('Perguntas frequentes do IPT') }}</title>
    <meta name="description" content="{{ $descricao ?? __('Respostas às perguntas mais frequentes sobre os serviços do Instituto Politécnico de Tomar.') }}">
    @if ($canonico)
        <link rel="canonical" href="{{ $canonico }}">
    @endif
    {{-- A mesma página em cada língua, para os motores de busca. O ?lang= é sempre explícito, para não depender da sessão. --}}
    @if (count(Idioma::disponiveis()) > 1)
        @foreach (Idioma::disponiveis() as $idioma)
            <link rel="alternate" hreflang="{{ Idioma::codigoHtml($idioma) }}" href="{{ request()->fullUrlWithQuery(['lang' => $idioma]) }}">
        @endforeach
    @endif
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <script src="{{ asset('js/pesquisa.js') }}" defer></script>
    {{ $head ?? '' }}
</head>
<body>
    <a class="saltar" href="#conteudo">{{ __('Saltar para o conteúdo') }}</a>

    <header class="cabecalho">
        <div class="contentor cabecalho-linha">
            <a class="marca" href="{{ route('faq.inicio') }}">
                <span class="marca-sigla" aria-hidden="true">IPT</span>
                <span class="marca-texto">
                    <span class="marca-nome">{{ __('Perguntas frequentes') }}</span>
                    <span class="marca-instituicao">{{ __('Instituto Politécnico de Tomar') }}</span>
                </span>
            </a>
            <div class="cabecalho-acoes">
                {{-- VERSÃO 0: seletor "Ver respostas para" (tipo de pessoa) desativado a pedido do
                     Dr. Joaquim Pombo. Para reativar, descomentar todos os blocos marcados com «VERSÃO 0»,
                     exceto os da gamificação («VERSÃO 0: gamificação»).
                <form class="tipo-pessoa" method="POST" action="{{ route('faq.tipo-pessoa') }}">
                    @csrf
                    <svg class="tipo-pessoa-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.5"></circle>
                        <path d="M4.5 20a7.5 7.5 0 0 1 15 0"></path>
                    </svg>
                    <label class="so-leitor" for="tipo-pessoa">{{ __('Ver respostas para') }}</label>
                    <span class="tipo-pessoa-campo">
                        <select id="tipo-pessoa" name="tipo_pessoa" onchange="this.form.submit()">
                            <option value="" @selected($tipoPessoa === null)>{{ __('Visitante') }}</option>
                            @foreach ($tiposPessoa as $tipo)
                                <option value="{{ $tipo->id }}" @selected($tipoPessoa?->is($tipo))>{{ $tipo->traduzir('nome') }}</option>
                            @endforeach
                        </select>
                    </span>
                    <noscript><button type="submit">{{ __('Aplicar') }}</button></noscript>
                </form>
                --}}
                <a class="cabecalho-pesquisa" href="{{ route('faq.pesquisa') }}"><x-lupa /> <span>{{ __('Pesquisar') }}</span></a>

                {{-- Seletor de língua: ligações simples (?lang=), funcionam sem JavaScript. --}}
                @if (count(Idioma::disponiveis()) > 1)
                    <nav class="idiomas" aria-label="{{ __('Língua') }}">
                        <ul>
                            @foreach (Idioma::disponiveis() as $idioma)
                                <li>
                                    <a
                                        href="{{ request()->fullUrlWithQuery(['lang' => $idioma]) }}"
                                        lang="{{ Idioma::codigoHtml($idioma) }}"
                                        hreflang="{{ Idioma::codigoHtml($idioma) }}"
                                        @if ($idioma === Idioma::atual()) aria-current="true" @endif
                                    ><abbr title="{{ Idioma::nome($idioma) }}">{{ strtoupper($idioma) }}</abbr></a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
            </div>
        </div>
    </header>

    <main id="conteudo" tabindex="-1">
        @isset($topo)
            <div @class(['topo', 'topo-destaque' => $destaque])>
                <div class="contentor">
                    {{ $topo }}
                </div>
            </div>
        @endisset

        <div class="contentor corpo">
            {{ $slot }}
        </div>
    </main>

    <footer class="rodape">
        <div class="contentor">
            <p class="rodape-nome">{{ __('Instituto Politécnico de Tomar · Perguntas frequentes') }}</p>
            <p>{{ __('Prova de conceito. O conteúdo atual é apenas de exemplo.') }}</p>
        </div>
    </footer>
</body>
</html>
