{{--
    "Esta resposta foi útil?", em dois passos:

    1. Sim ou Não (fica logo gravado).
    2. Só depois de um "Não": o que podemos melhorar (motivo e/ou sugestão, opcional).

    Com JavaScript (public/js/avaliacao.js) tudo acontece sem recarregar a página. Sem
    JavaScript, cada passo envia o formulário e a página volta com o passo seguinte, a partir
    do que está na sessão.
--}}
@use('App\Enums\MotivoAvaliacao')
@use('App\Models\Avaliacao')
@props(['pergunta', 'servico' => null])

@php
    $avaliada = session('avaliacao.pergunta') === $pergunta->id;
    $completarUrl = $avaliada ? session('avaliacao.completar_url') : null;
    $mostrarAjuda = $avaliada && session('avaliacao.util') === false;

    // VERSÃO 0: gamificação desativada (ver o bloco das estrelas, mais abaixo).
    // // Contributos da pessoa: a partir de quantas respostas avaliadas se ganha cada estrela.
    // // A contagem fica só no browser dela (ver avaliacao.js).
    // $niveis = [
    //     ['a_partir_de' => 1, 'nome' => __('Primeira ajuda')],
    //     ['a_partir_de' => 3, 'nome' => __('Olhar atento')],
    //     ['a_partir_de' => 6, 'nome' => __('Grande ajuda')],
    //     ['a_partir_de' => 10, 'nome' => __('Contributo de ouro')],
    // ];

    // Ícone do polegar (desenho simples em SVG; o "Não" usa o mesmo, virado ao contrário).
    $polegar = '<svg class="avaliacao-icone" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/></svg>';
@endphp

<section
    @class(['avaliacao', 'avaliacao-respondida' => $avaliada && ! $completarUrl])
    aria-labelledby="titulo-avaliacao"
    data-avaliacao
    data-pergunta="{{ $pergunta->slug }}"
    data-mensagem-erro="{{ __('Não foi possível registar a sua opinião. Tente novamente.') }}"
>
    @unless ($avaliada)
        <form class="avaliacao-voto" method="post" action="{{ route('faq.avaliar', $pergunta->slug) }}" data-avaliacao-voto>
            @csrf
            <h2 id="titulo-avaliacao">{{ __('Esta resposta foi útil?') }}</h2>
            <div class="avaliacao-botoes">
                <button type="submit" name="util" value="1">{!! $polegar !!} {{ __('Sim') }}</button>
                <button type="submit" name="util" value="0" class="avaliacao-nao">{!! $polegar !!} {{ __('Não') }}</button>
            </div>
        </form>
    @else
        <h2 id="titulo-avaliacao" class="so-leitor">{{ __('Esta resposta foi útil?') }}</h2>
    @endunless

    <p class="avaliacao-estado" role="status" tabindex="-1">{{ $avaliada ? session('avaliacao.mensagem') : '' }}</p>

    {{-- Passo 2. O endereço (assinado) só existe depois do "Não"; com JavaScript, é o avaliacao.js que o preenche. --}}
    @if ($completarUrl || ! $avaliada)
        <form class="avaliacao-sugestao" method="post" action="{{ $completarUrl }}" data-avaliacao-sugestao {{ $completarUrl ? '' : 'hidden' }}>
            @csrf
            @method('PATCH')

            <fieldset>
                <legend tabindex="-1">{{ __('O que podemos melhorar?') }}</legend>
                <div class="avaliacao-motivos">
                    @foreach (MotivoAvaliacao::cases() as $motivo)
                        <label>
                            <input type="radio" name="motivo" value="{{ $motivo->value }}" @checked(old('motivo') === $motivo->value)>
                            <span>{{ $motivo->getLabel() }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <label class="avaliacao-comentario" for="avaliacao-comentario">{{ __('O que gostava de ter encontrado aqui? (opcional)') }}</label>
            <textarea id="avaliacao-comentario" name="comentario" rows="3" maxlength="{{ Avaliacao::MAXIMO_COMENTARIO }}" aria-describedby="avaliacao-privacidade">{{ old('comentario') }}</textarea>
            <p class="avaliacao-nota" id="avaliacao-privacidade">
                {{ __('É anónimo e por isso não conseguimos responder-lhe. Não escreva dados pessoais, como o nome ou o número de aluno.') }}
            </p>

            <p class="avaliacao-erro" role="alert" data-mensagem-vazio="{{ __('Escolha um motivo ou escreva uma sugestão.') }}">{{ $completarUrl ? $errors->first() : '' }}</p>

            <div class="avaliacao-acoes">
                <button type="submit" class="avaliacao-enviar">{{ __('Enviar sugestão') }}</button>
                {{-- Só com JavaScript: sem ele basta sair da página, o "Não" já está gravado. --}}
                <button type="button" class="avaliacao-saltar" data-avaliacao-saltar hidden>{{ __('Agora não') }}</button>
            </div>
        </form>
    @endif

    {{-- VERSÃO 0: gamificação (estrelas e confetes) desativada. Volta quando houver contas, ligada
         à conta de cada pessoa, tal como as respostas por tipo de pessoa. Para reativar,
         descomentar todos os blocos marcados com «VERSÃO 0: gamificação».
         Só com JavaScript: estrelas ganhas por avaliar respostas.
    <div
        class="avaliacao-contributos"
        data-avaliacao-contributos
        data-niveis="{{ json_encode($niveis) }}"
        data-texto-um="{{ __('Já deu a sua opinião sobre 1 resposta.') }}"
        data-texto-varios="{{ __('Já deu a sua opinião sobre :total respostas.') }}"
        data-texto-falta-um="{{ __('Falta 1 para «:nivel».') }}"
        data-texto-faltam="{{ __('Faltam :falta para «:nivel».') }}"
        data-texto-completo="{{ __('Tem todas as estrelas. Obrigado por ajudar tanto!') }}"
        data-texto-nova="{{ __('Nova estrela: :nivel!') }}"
        hidden
    >
        <p class="avaliacao-contributos-texto"></p>
        <ol class="avaliacao-estrelas" aria-hidden="true">
            @foreach ($niveis as $nivel)
                <li>
                    <svg viewBox="0 0 24 24" width="28" height="28" focusable="false"><path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9Z"/></svg>
                    <span>{{ $nivel['nome'] }}</span>
                </li>
            @endforeach
        </ol>
        <p class="avaliacao-nota">
            {{ __('Esta contagem fica só neste browser, não a recebemos.') }}
            <button type="button" data-avaliacao-apagar>{{ __('Apagar') }}</button>
        </p>
    </div>
    --}}

    {{-- Só depois de um "Não". Com JavaScript, é o avaliacao.js que retira o hidden. --}}
    @if ($servico?->temContactos())
        <div class="avaliacao-ajuda" data-avaliacao-ajuda {{ $mostrarAjuda ? '' : 'hidden' }}>
            <p>{{ __('Precisa de mais ajuda? Contacte') }} <strong>{{ $servico->traduzir('nome') }}</strong>:</p>
            <x-contactos-servico :servico="$servico" />
        </div>
    @endif
</section>
