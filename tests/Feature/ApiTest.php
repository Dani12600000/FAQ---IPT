<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Pergunta;
use App\Models\Pesquisa;
use App\Models\Servico;
use App\Models\Tema;
use App\Models\TipoPessoa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private Servico $servico;

    private Categoria $categoria;

    private Tema $tema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servico = Servico::create(['nome' => 'Biblioteca', 'slug' => 'biblioteca', 'ordem' => 1]);
        $this->categoria = Categoria::create(['nome' => 'Empréstimos', 'slug' => 'emprestimos']);
        $this->tema = Tema::create(['nome' => 'Renovações', 'slug' => 'renovacoes']);
        $this->servico->categorias()->save($this->categoria);
        $this->categoria->temas()->attach($this->tema);

        $this->tema->perguntas()->attach([
            $this->pergunta('Quantos livros posso requisitar?', 'quantos-livros')->id => ['ordem' => 2],
            $this->pergunta('Como renovo um empréstimo?', 'como-renovo')->id => ['ordem' => 1],
            $this->pergunta('Rascunho', 'rascunho', publicada: false)->id => ['ordem' => 3],
        ]);
    }

    public function test_lista_os_servicos_ativos_por_ordem(): void
    {
        Servico::create(['nome' => 'Ação Social', 'slug' => 'acao-social', 'ordem' => 0]);
        Servico::create(['nome' => 'Inativo', 'slug' => 'inativo', 'ativo' => false]);

        $this->getJson('/api/servicos')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'acao-social')
            ->assertJsonPath('data.1.slug', 'biblioteca')
            ->assertJsonPath('data.1.url', url('/biblioteca'));
    }

    public function test_devolve_a_arvore_completa_do_servico_pela_ordem_das_ligacoes(): void
    {
        $this->getJson('/api/servicos/biblioteca')
            ->assertOk()
            ->assertJsonPath('data.categorias.0.slug', 'emprestimos')
            ->assertJsonPath('data.categorias.0.temas.0.slug', 'renovacoes')
            ->assertJsonCount(2, 'data.categorias.0.temas.0.perguntas')
            ->assertJsonPath('data.categorias.0.temas.0.perguntas.0.slug', 'como-renovo')
            ->assertJsonPath('data.categorias.0.temas.0.perguntas.0.ordem', 1)
            ->assertJsonPath('data.categorias.0.temas.0.perguntas.1.slug', 'quantos-livros')
            ->assertJsonPath('data.categorias.0.temas.0.perguntas.0.url', url('/p/como-renovo'));
    }

    public function test_a_arvore_nao_inclui_o_que_esta_inativo(): void
    {
        $this->tema->update(['ativo' => false]);

        $this->getJson('/api/servicos/biblioteca')
            ->assertOk()
            ->assertJsonCount(0, 'data.categorias.0.temas');

        $this->servico->update(['ativo' => false]);
        $this->getJson('/api/servicos/biblioteca')->assertNotFound();
    }

    public function test_devolve_a_pergunta_com_resposta_e_caminhos(): void
    {
        $this->getJson('/api/perguntas/como-renovo')
            ->assertOk()
            ->assertJsonPath('data.pergunta', 'Como renovo um empréstimo?')
            ->assertJsonPath('data.resposta', '<p><strong>Resposta</strong> de exemplo.</p>')
            ->assertJsonPath('data.resposta_texto', 'Resposta de exemplo.')
            ->assertJsonPath('data.caminhos.0.servico.slug', 'biblioteca')
            ->assertJsonPath('data.caminhos.0.url', url('/biblioteca/emprestimos/renovacoes/como-renovo'));

        $this->getJson('/api/perguntas/rascunho')->assertNotFound();
        $this->getJson('/api/perguntas/nao-existe')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_a_api_inclui_e_pesquisa_respostas_por_tipo_de_pessoa(): void
    {
        // VERSÃO 0: respostas por tipo de pessoa desativadas (ver «VERSÃO 0» no código).
        $this->markTestSkipped('Versão 0: respostas por tipo de pessoa desativadas.');

        $tipo = TipoPessoa::create(['nome' => 'Estudante', 'slug' => 'estudante']);
        $inativo = TipoPessoa::create(['nome' => 'Antigo', 'slug' => 'antigo', 'ativo' => false]);
        $pergunta = Pergunta::firstWhere('slug', 'como-renovo');
        $pergunta->respostasPorTipo()->create([
            'tipo_pessoa_id' => $tipo->id,
            'resposta' => '<p>Resposta só para estudantes.</p>',
        ]);
        $pergunta->respostasPorTipo()->create([
            'tipo_pessoa_id' => $inativo->id,
            'resposta' => '<p>Resposta antiga.</p>',
        ]);

        // Sem tipo indicado, a API devolve a resposta geral (de visitante).
        $this->getJson('/api/perguntas/como-renovo')
            ->assertJsonPath('data.resposta', '<p><strong>Resposta</strong> de exemplo.</p>')
            ->assertJsonPath('data.respostas_por_tipo.estudante.resposta', '<p>Resposta só para estudantes.</p>')
            ->assertJsonMissingPath('data.respostas_por_tipo.antigo');

        // Com o parâmetro, a resposta principal é a do tipo pedido, em HTML e em texto.
        $this->getJson('/api/perguntas/como-renovo?tipo_pessoa=estudante')
            ->assertJsonPath('data.resposta', '<p>Resposta só para estudantes.</p>')
            ->assertJsonPath('data.resposta_texto', 'Resposta só para estudantes.');

        // Um tipo desconhecido ou desativado cai na resposta geral.
        $this->getJson('/api/perguntas/como-renovo?tipo_pessoa=inexistente')
            ->assertJsonPath('data.resposta', '<p><strong>Resposta</strong> de exemplo.</p>');

        $this->getJson('/api/perguntas/como-renovo?tipo_pessoa=antigo')
            ->assertJsonPath('data.resposta', '<p><strong>Resposta</strong> de exemplo.</p>');

        $this->getJson('/api/pesquisa?q=estudantes')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.slug', 'como-renovo');

        $this->getJson('/api/pesquisa?q=renovo&tipo_pessoa=estudante')
            ->assertJsonPath('data.0.resposta', '<p>Resposta só para estudantes.</p>');

        $this->getJson('/api/servicos/biblioteca?tipo_pessoa=estudante')
            ->assertJsonPath('data.categorias.0.temas.0.perguntas.0.resposta', '<p>Resposta só para estudantes.</p>');
    }

    public function test_pesquisa_e_so_regista_quando_pedido(): void
    {
        $this->getJson('/api/pesquisa?q=renovo')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.slug', 'como-renovo');
        $this->assertSame(0, Pesquisa::count());

        $this->getJson('/api/pesquisa?q=renovo&registar=1');
        $this->assertDatabaseHas('pesquisas', ['termo' => 'renovo', 'resultados' => 1]);
    }

    public function test_filtra_a_pesquisa_pelo_servico_onde_as_perguntas_aparecem(): void
    {
        $outroServico = Servico::create(['nome' => 'Ação Social', 'slug' => 'acao-social']);
        $outraCategoria = Categoria::create(['nome' => 'Apoios', 'slug' => 'apoios']);
        $outroTema = Tema::create(['nome' => 'Bolsas', 'slug' => 'bolsas']);
        $outroServico->categorias()->save($outraCategoria);
        $outraCategoria->temas()->attach($outroTema);
        $outroTema->perguntas()->attach([
            Pergunta::firstWhere('slug', 'como-renovo')->id,
            $this->pergunta('Como pedir um apoio?', 'como-pedir-apoio')->id,
        ]);

        $biblioteca = $this->getJson('/api/pesquisa?q=exemplo&servico=biblioteca')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->assertEqualsCanonicalizing(
            ['como-renovo', 'quantos-livros'],
            $biblioteca->json('data.*.slug'),
        );

        $acaoSocial = $this->getJson('/api/pesquisa?q=exemplo&servico=acao-social')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->assertEqualsCanonicalizing(
            ['como-renovo', 'como-pedir-apoio'],
            $acaoSocial->json('data.*.slug'),
        );

        $this->getJson('/api/pesquisa?q=exemplo')->assertOk()->assertJsonPath('total', 3);
        $this->getJson('/api/pesquisa?q=exemplo&servico=')->assertOk()->assertJsonPath('total', 3);
    }

    public function test_filtro_de_servico_ignora_categoria_e_tema_inativos(): void
    {
        foreach ([$this->categoria, $this->tema] as $inativo) {
            $inativo->update(['ativo' => false]);

            $this->getJson('/api/pesquisa?q=renovo&servico=biblioteca')
                ->assertOk()
                ->assertJsonPath('total', 0)
                ->assertJsonCount(0, 'data');

            $inativo->update(['ativo' => true]);
        }
    }

    public function test_devolve_404_para_filtro_de_servico_desconhecido_ou_inativo(): void
    {
        $this->servico->update(['ativo' => false]);

        $this->getJson('/api/pesquisa?q=renovo&servico=biblioteca')
            ->assertNotFound()
            ->assertJsonStructure(['message']);

        $this->getJson('/api/pesquisa?q=renovo&servico=nao-existe')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_rejeita_filtro_de_servico_com_formato_invalido(): void
    {
        $this->getJson('/api/pesquisa?q=renovo&servico[]=biblioteca')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['servico' => 'O campo servico tem de ser texto.']);
    }

    public function test_a_resposta_da_api_e_sanitizada(): void
    {
        Pergunta::where('slug', 'como-renovo')->first()->update(['resposta' => '<p onclick="x()">Ok</p><script>alert(1)</script>']);

        $resposta = $this->getJson('/api/perguntas/como-renovo')->json('data.resposta');

        $this->assertStringNotContainsString('script', $resposta);
        $this->assertStringNotContainsString('onclick', $resposta);
    }

    public function test_o_cors_so_aceita_os_sites_configurados(): void
    {
        config(['cors.allowed_origins' => ['https://www.ipt.pt', 'https://portal.ipt.pt']]);

        $this->getJson('/api/servicos', ['Origin' => 'https://portal.ipt.pt'])
            ->assertHeader('Access-Control-Allow-Origin', 'https://portal.ipt.pt');

        $this->getJson('/api/servicos', ['Origin' => 'https://outro-site.example'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_com_a_lista_de_sites_vazia_o_cors_nao_aceita_nenhum_site(): void
    {
        config(['cors.allowed_origins' => []]);

        $this->getJson('/api/servicos', ['Origin' => 'https://www.ipt.pt'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_sem_a_variavel_o_cors_so_fica_aberto_em_ambiente_local(): void
    {
        $this->assertSame(['*'], $this->origensCors('local', null));
        $this->assertSame([], $this->origensCors('production', null));
        $this->assertSame(['https://www.ipt.pt'], $this->origensCors('production', 'https://www.ipt.pt'));
    }

    /**
     * Lê config/cors.php como se o .env tivesse estes valores.
     *
     * @return array<int, string>
     */
    private function origensCors(string $ambiente, ?string $origens): array
    {
        $variaveis = ['APP_ENV' => $ambiente, 'CORS_ALLOWED_ORIGINS' => $origens];
        $originais = array_map(fn (string $nome) => getenv($nome) ?: null, array_combine(array_keys($variaveis), array_keys($variaveis)));

        $definir = function (array $valores): void {
            foreach ($valores as $nome => $valor) {
                unset($_SERVER[$nome], $_ENV[$nome]);
                putenv($valor === null ? $nome : "{$nome}={$valor}");
            }
        };

        $definir($variaveis);

        try {
            return array_values((require config_path('cors.php'))['allowed_origins']);
        } finally {
            $definir($originais);
        }
    }

    public function test_inclui_os_contactos_do_servico(): void
    {
        $this->servico->update(['email' => 'biblioteca@example.com', 'pagina_url' => 'https://example.com/biblioteca']);

        $this->getJson('/api/servicos')
            ->assertJsonPath('data.0.contactos.email', 'biblioteca@example.com')
            ->assertJsonPath('data.0.contactos.telefone', null);

        $this->getJson('/api/servicos/biblioteca')
            ->assertJsonPath('data.contactos.pagina_url', 'https://example.com/biblioteca');
    }

    public function test_inclui_a_data_da_ultima_alteracao_do_texto(): void
    {
        $this->travelTo('2026-03-10 12:00:00');
        $pergunta = Pergunta::firstWhere('slug', 'como-renovo');
        $pergunta->update(['resposta' => '<p>Resposta de exemplo, revista.</p>']);

        $this->travelTo('2026-05-20 12:00:00');
        $pergunta->update(['rever_ate' => '2027-01-01']);

        $data = now()->setDateTime(2026, 3, 10, 12, 0)->toIso8601String();

        $this->getJson('/api/perguntas/como-renovo')->assertJsonPath('data.atualizado_em', $data);
        $this->getJson('/api/servicos/biblioteca')->assertJsonPath('data.categorias.0.temas.0.perguntas.0.atualizado_em', $data);
        $this->getJson('/api/pesquisa?q=renovo')->assertJsonPath('data.0.atualizado_em', $data);
    }

    public function test_avalia_uma_resposta_em_dois_passos(): void
    {
        $url = $this->postJson('/api/perguntas/como-renovo/avaliacoes', ['util' => false])
            ->assertCreated()
            ->assertJsonPath('data.util', false)
            ->assertJsonPath('data.mensagem', 'Obrigado. A sua opinião ajuda-nos a melhorar esta resposta.')
            ->json('data.completar_url');

        $this->assertStringStartsWith(url('/api/avaliacoes/'), $url);

        $this->patchJson($url, ['motivo' => 'incompleta', 'comentario' => 'Faltam os prazos.'])
            ->assertOk()
            ->assertJsonPath('data.motivo', 'incompleta')
            ->assertJsonPath('data.comentario', 'Faltam os prazos.')
            ->assertJsonPath('data.completar_url', null);

        $this->assertDatabaseCount('avaliacoes', 1);
        $this->assertDatabaseHas('avaliacoes', ['util' => false, 'motivo' => 'incompleta', 'comentario' => 'Faltam os prazos.']);
    }

    public function test_avalia_uma_resposta_num_so_pedido(): void
    {
        $this->postJson('/api/perguntas/como-renovo/avaliacoes', ['util' => true])
            ->assertCreated()
            ->assertJsonPath('data.completar_url', null);

        $this->postJson('/api/perguntas/como-renovo/avaliacoes?lang=en', ['util' => false, 'comentario' => 'Too short.'])
            ->assertCreated()
            ->assertJsonPath('data.comentario', 'Too short.')
            ->assertJsonPath('data.mensagem', 'Suggestion received, thank you! Ideas like this make the answers better.');
    }

    public function test_o_endereco_para_completar_mantem_a_lingua_e_tem_de_estar_assinado(): void
    {
        $url = $this->postJson('/api/perguntas/como-renovo/avaliacoes?lang=en', ['util' => false])->json('data.completar_url');

        $this->patchJson(strtok($url, '?'), ['motivo' => 'outro'])->assertForbidden();
        $this->patchJson($url, [])->assertJsonValidationErrors(['motivo' => 'Choose a reason']);
    }

    public function test_nao_avalia_perguntas_por_publicar_nem_valores_invalidos(): void
    {
        $this->postJson('/api/perguntas/rascunho/avaliacoes', ['util' => true])->assertNotFound();
        $this->postJson('/api/perguntas/como-renovo/avaliacoes', [])->assertJsonValidationErrors('util');
        $this->postJson('/api/perguntas/como-renovo/avaliacoes', ['util' => false, 'motivo' => 'inventado'])->assertJsonValidationErrors('motivo');

        $this->assertDatabaseCount('avaliacoes', 0);
    }

    public function test_lista_os_motivos_na_lingua_pedida(): void
    {
        $this->getJson('/api/avaliacoes/motivos')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.1', ['valor' => 'incompleta', 'texto' => 'Falta informação']);

        $this->getJson('/api/avaliacoes/motivos?lang=en')->assertJsonPath('data.1.texto', 'Information is missing');
    }

    public function test_o_cors_deixa_um_site_configurado_enviar_feedback(): void
    {
        config(['cors.allowed_origins' => ['https://www.ipt.pt']]);

        foreach (['POST' => '/api/perguntas/como-renovo/avaliacoes', 'PATCH' => '/api/avaliacoes/1'] as $metodo => $caminho) {
            $metodos = $this->options($caminho, [], ['Origin' => 'https://www.ipt.pt', 'Access-Control-Request-Method' => $metodo])
                ->assertHeader('Access-Control-Allow-Origin', 'https://www.ipt.pt')
                ->headers->get('Access-Control-Allow-Methods');

            $this->assertStringContainsString($metodo, $metodos);
        }
    }

    public function test_o_feedback_tem_o_seu_limite_exceto_para_os_ips_da_lista(): void
    {
        config(['faq.limites.avaliacoes_por_minuto' => 1]);
        $avaliar = fn () => $this->postJson('/api/perguntas/como-renovo/avaliacoes', ['util' => true]);

        $avaliar()->assertCreated();
        $avaliar()->assertTooManyRequests();

        config(['faq.limites.api_ips_sem_limite' => ['127.0.0.1']]);
        $avaliar()->assertCreated();
        $avaliar()->assertCreated();
    }

    public function test_o_limite_de_pedidos_vem_da_configuracao(): void
    {
        config(['faq.limites.api_por_minuto' => 2]);

        $this->getJson('/api/servicos')->assertOk();
        $this->getJson('/api/servicos')->assertOk();
        $this->getJson('/api/servicos')->assertTooManyRequests();
    }

    public function test_os_ips_da_lista_nao_tem_limite(): void
    {
        config([
            'faq.limites.api_por_minuto' => 1,
            'faq.limites.api_ips_sem_limite' => ['192.0.2.10', '10.0.0.0/24'],
        ]);

        foreach (['192.0.2.10', '10.0.0.7'] as $ip) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip]);

            $this->getJson('/api/servicos')->assertOk();
            $this->getJson('/api/servicos')->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99']);

        $this->getJson('/api/servicos')->assertOk();
        $this->getJson('/api/servicos')->assertTooManyRequests();
    }

    public function test_a_documentacao_da_api_esta_disponivel_fora_do_ambiente_local(): void
    {
        $this->assertFalse($this->app->environment('local'));

        $this->get('/docs/api')
            ->assertOk()
            ->assertSee('API do FAQ do IPT');
    }

    public function test_a_especificacao_openapi_descreve_todos_os_endpoints(): void
    {
        $especificacao = $this->getJson('/docs/api.json')->assertOk();

        $this->assertSame(
            [
                '/servicos', '/servicos/{servico}', '/perguntas/{pergunta}', '/pesquisa',
                '/avaliacoes/motivos', '/perguntas/{pergunta}/avaliacoes', '/avaliacoes/{avaliacao}',
            ],
            array_keys($especificacao->json('paths')),
        );
        $especificacao->assertJsonPath('paths./pesquisa.get.parameters.0.name', 'q');
        $especificacao->assertJsonPath('paths./pesquisa.get.parameters.1.name', 'servico');
    }

    private function pergunta(string $texto, string $slug, bool $publicada = true): Pergunta
    {
        return Pergunta::create([
            'pergunta' => $texto,
            'slug' => $slug,
            'resposta' => '<p><strong>Resposta</strong> de exemplo.</p>',
            'publicada' => $publicada,
        ]);
    }
}
