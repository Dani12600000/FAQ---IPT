<?php

// Definições próprias do FAQ. Os valores vêm do .env; o código lê-os com config('faq.…').

return [

    // Permite a um serviço criar a sua própria cópia de uma pergunta partilhada.
    // Congelada até se decidir se fica, porque reintroduz respostas duplicadas.
    // Desligada, deixa de se poder criar e gerir cópias; as que existem continuam
    // a aparecer no site como perguntas normais.
    'versao_propria' => env('FAQ_VERSAO_PROPRIA', true),

    // Línguas do site e da API. A primeira é a principal: está nas colunas sem sufixo
    // (nome, pergunta, resposta...) e é usada sempre que falta uma tradução. As outras
    // estão nas colunas com o sufixo da língua (nome_en, resposta_en...).
    // Com FAQ_INGLES=false, o site e a API ficam só em português.
    'idiomas' => array_values(array_filter([
        'pt',
        env('FAQ_INGLES', true) ? 'en' : null,
    ])),

    // Durante quantos meses se guardam as pesquisas feitas no site (podem ter dados pessoais).
    'pesquisas_meses_a_guardar' => (int) env('PESQUISAS_MESES_A_GUARDAR', 12),

    // Durante quantos meses se guarda o texto das sugestões deixadas por quem respondeu que uma
    // resposta não foi útil (pode ter dados pessoais). O sim/não e o motivo não são apagados.
    'comentarios_meses_a_guardar' => (int) env('COMENTARIOS_MESES_A_GUARDAR', 12),

    // Pedidos por minuto e por IP. Os valores são altos porque, na rede do IPT, muitas
    // pessoas saem para a Internet com o mesmo IP.
    'limites' => [
        'api_por_minuto' => (int) env('API_LIMITE_POR_MINUTO', 600),
        'avaliacoes_por_minuto' => (int) env('AVALIACOES_LIMITE_POR_MINUTO', 60),

        // IPs (ou redes, como 10.0.0.0/24) que usam a API e avaliam sem limite, por exemplo o
        // servidor do site do IPT. Separados por vírgulas.
        'api_ips_sem_limite' => array_filter(array_map('trim', explode(',', (string) env('API_IPS_SEM_LIMITE', '')))),
    ],

];
