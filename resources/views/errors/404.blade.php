<x-layout :titulo="__('Página não encontrada')">
    <x-slot:topo>
        <x-breadcrumb :itens="[
            ['label' => __('Página não encontrada'), 'url' => null],
        ]" />

        <h1>{{ __('Página não encontrada') }}</h1>
        <p class="introducao">{{ __('O endereço pode estar errado ou a página pode já não estar disponível. Experimente pesquisar ou') }} <a href="{{ route('faq.inicio') }}">{{ __('volte ao início') }}</a>.</p>
    </x-slot:topo>

    <x-pesquisa />
</x-layout>
