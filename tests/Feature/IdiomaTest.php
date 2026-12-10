<?php

namespace Tests\Feature;

use App\Filament\Resources\Perguntas\Pages\EditPergunta;
use App\Filament\Resources\Servicos\Pages\EditServico;
use App\Models\Categoria;
use App\Models\Pergunta;
use App\Models\Pesquisa;
use App\Models\Servico;
use App\Models\Tema;
use App\Models\TipoPessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Versão em inglês: escolha da língua, traduções e alternativa em português.
 */
class IdiomaTest extends TestCase
{
    use RefreshDatabase;

    private Pergunta $traduzida;

    private Pergunta $porTraduzir;

    protected function setUp(): void
    {
        parent::setUp();

        // Biblioteca → Empréstimos → Renovações, com uma pergunta traduzida e outra não.
        $servico = Servico::create(['nome' => 'Biblioteca', 'nome_en' => 'Library', 'slug' => 'biblioteca']);
        $categoria = Categoria::create(['nome' => 'Empréstimos', 'nome_en' => 'Loans', 'slug' => 'emprestimos']);
        $tema = Tema::create(['nome' => 'Renovações', 'slug' => 'renovacoes']);

        $this->traduzida = Pergunta::create([
            'pergunta' => 'Como renovo um empréstimo?',
            'pergunta_en' => 'How do I renew a loan?',
            'slug' => 'como-renovo',
            'resposta' => '<p>Resposta em português.</p>',
            'resposta_en' => '<p>Answer in English.</p>',
            'publicada' => true,
        ]);
        $this->porTraduzir = Pergunta::create([
            'pergunta' => 'Quantos livros posso requisitar?',
            'slug' => 'quantos-livros',
            'resposta' => '<p>Só em português.</p>',
            'publicada' => true,
        ]);

        $servico->categorias()->attach($categoria);
        $categoria->temas()->attach($tema);
        $tema->perguntas()->attach([$this->traduzida->id => ['ordem' => 1], $this->porTraduzir->id => ['ordem' => 2]]);
    }

    public function test_sem_escolha_o_site_fica_em_portugues(): void
    {
        $this->get('/biblioteca')
            ->assertOk()
            ->assertSee('<html lang="pt-PT">', false)
            ->assertSee('Empréstimos')
            ->assertSee('Categorias');
    }

    public function test_com_lang_en_o_site_mostra_o_conteudo_e_a_interface_em_ingles(): void
    {
        $this->get('/biblioteca?lang=en')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Library')
            ->assertSee('Loans')
            ->assertSee('Categories')
            ->assertDontSee('Empréstimos');

        $this->get('/p/como-renovo?lang=en')
            ->assertSee('How do I renew a loan?')
            ->assertSee('Answer in English.')
            ->assertDontSee('Resposta em português.')
            ->assertSee('Was this answer helpful?')
            ->assertSee('<link rel="canonical" href="'.url('/p/como-renovo?lang=en').'">', false);
    }

    public function test_a_lingua_escolhida_fica_guardada_na_sessao(): void
    {
        $this->get('/?lang=en')->assertSessionHas('faq_idioma', 'en');

        $this->get('/p/como-renovo')->assertSee('Answer in English.');

        $this->get('/?lang=pt');
        $this->get('/p/como-renovo')->assertSee('Resposta em português.');
    }

    public function test_sem_traducao_mostra_o_portugues_com_aviso_e_marcado_com_lang(): void
    {
        $this->get('/p/quantos-livros?lang=en')
            ->assertOk()
            ->assertSee('Só em português.')
            ->assertSee('This answer is not yet available in English.')
            ->assertSee('<h1 id="titulo-pergunta"  lang="pt-PT" >', false)
            ->assertSee('<div class="resposta"  lang="pt-PT" >', false);

        // O tema não tem nome em inglês: aparece o português.
        $this->get('/biblioteca/emprestimos?lang=en')->assertSee('Renovações');

        // Em português não há aviso.
        $this->get('/p/quantos-livros')->assertDontSee('ainda não está disponível');
    }

    public function test_uma_lingua_desconhecida_e_ignorada(): void
    {
        $this->get('/p/como-renovo?lang=xx')
            ->assertOk()
            ->assertSee('Resposta em português.');
    }

    public function test_com_o_ingles_desligado_o_site_fica_so_em_portugues(): void
    {
        config(['faq.idiomas' => ['pt']]);

        $this->get('/p/como-renovo?lang=en')
            ->assertSee('Resposta em português.')
            ->assertDontSee('hreflang', false);
    }

    public function test_a_resposta_do_tipo_de_pessoa_em_ingles_tem_prioridade(): void
    {
        // VERSÃO 0: respostas por tipo de pessoa desativadas (ver «VERSÃO 0» no código).
        $this->markTestSkipped('Versão 0: respostas por tipo de pessoa desativadas.');

        $aluno = TipoPessoa::create(['nome' => 'Aluno', 'nome_en' => 'Student', 'slug' => 'aluno']);
        $docente = TipoPessoa::create(['nome' => 'Docente', 'slug' => 'docente']);

        $this->traduzida->respostasPorTipo()->create([
            'tipo_pessoa_id' => $aluno->id,
            'resposta' => '<p>Para alunos.</p>',
            'resposta_en' => '<p>For students.</p>',
        ]);
        $this->traduzida->respostasPorTipo()->create([
            'tipo_pessoa_id' => $docente->id,
            'resposta' => '<p>Para docentes.</p>',
        ]);

        $this->post('/tipo-pessoa', ['tipo_pessoa' => $aluno->id]);
        $this->get('/p/como-renovo?lang=en')
            ->assertSee('For students.')
            ->assertSee('Student');

        // O docente não tem resposta em inglês: a resposta geral em inglês vem antes da do docente em português.
        $this->post('/tipo-pessoa', ['tipo_pessoa' => $docente->id]);
        $this->get('/p/como-renovo?lang=en')
            ->assertSee('Answer in English.')
            ->assertDontSee('Para docentes.');

        // Em português continua a ser a do docente.
        $this->get('/p/como-renovo?lang=pt')->assertSee('Para docentes.');
    }

    public function test_a_api_devolve_ingles_com_lang_en_e_diz_em_que_lingua_vem_a_resposta(): void
    {
        $this->getJson('/api/perguntas/como-renovo?lang=en')
            ->assertOk()
            ->assertJsonPath('data.pergunta', 'How do I renew a loan?')
            ->assertJsonPath('data.resposta', '<p>Answer in English.</p>')
            ->assertJsonPath('data.resposta_texto', 'Answer in English.')
            ->assertJsonPath('data.idioma', 'en')
            ->assertJsonPath('data.url', url('/p/como-renovo?lang=en'))
            ->assertJsonPath('data.caminhos.0.servico.nome', 'Library');

        $this->getJson('/api/perguntas/quantos-livros?lang=en')
            ->assertJsonPath('data.resposta', '<p>Só em português.</p>')
            ->assertJsonPath('data.idioma', 'pt');

        // Sem lang, português (a API não guarda a língua de pedidos anteriores).
        $this->getJson('/api/perguntas/como-renovo')
            ->assertJsonPath('data.pergunta', 'Como renovo um empréstimo?')
            ->assertJsonPath('data.idioma', 'pt')
            ->assertJsonPath('data.url', url('/p/como-renovo'));

        $this->getJson('/api/servicos?lang=en')->assertJsonPath('data.0.nome', 'Library');
    }

    public function test_a_pesquisa_encontra_palavras_em_ingles_e_regista_a_lingua(): void
    {
        $this->get('/pesquisa?q=renew&lang=en')
            ->assertSee('How do I renew a loan?')
            ->assertSee('1 result for');

        $this->getJson('/api/pesquisa?q=renew&lang=en')->assertJsonPath('total', 1);

        $this->assertDatabaseHas(Pesquisa::class, ['termo' => 'renew', 'idioma' => 'en']);
    }

    public function test_uma_resposta_em_ingles_vazia_fica_por_traduzir(): void
    {
        $this->traduzida->update(['resposta_en' => '<p></p>']);

        $this->assertNull($this->traduzida->fresh()->resposta_en);
        $this->assertNull($this->traduzida->fresh()->resposta_texto_en);
        $this->get('/p/como-renovo?lang=en')->assertSee('Resposta em português.');
    }

    public function test_o_historico_guarda_e_repoe_o_texto_em_ingles(): void
    {
        $this->traduzida->update(['resposta_en' => '<p>New English answer.</p>']);

        $this->assertSame(2, $this->traduzida->versaoAtual());

        $primeira = $this->traduzida->versoes()->where('numero', 1)->first();
        $this->assertSame('<p>Answer in English.</p>', $primeira->resposta_en);

        $this->traduzida->reporVersao($primeira);
        $this->assertSame('<p>Answer in English.</p>', $this->traduzida->fresh()->resposta_en);
    }

    public function test_o_backoffice_grava_as_traducoes(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $servico = Servico::where('slug', 'biblioteca')->first();

        Livewire::test(EditServico::class, ['record' => $servico->getRouteKey()])
            ->assertSee('Inglês')
            ->fillForm(['descricao_en' => 'Loans and digital resources.', 'horario_en' => 'Weekdays, 9am to 5pm'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Weekdays, 9am to 5pm', $servico->fresh()->horario_en);

        Livewire::test(EditPergunta::class, ['record' => $this->porTraduzir->getRouteKey()])
            ->fillForm([
                'servico_id' => $servico->id,
                'pergunta_en' => 'How many books can I borrow?',
                'resposta_en' => '<p>Translated answer.</p>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $pergunta = $this->porTraduzir->fresh();
        $this->assertSame('How many books can I borrow?', $pergunta->pergunta_en);
        $this->assertSame('Translated answer.', $pergunta->resposta_texto_en);
    }

    public function test_o_sitemap_inclui_as_paginas_em_ingles(): void
    {
        $this->get('/sitemap.xml')
            ->assertSee('<loc>'.url('/p/como-renovo').'</loc>', false)
            ->assertSee('<loc>'.url('/p/como-renovo?lang=en').'</loc>', false);
    }
}
