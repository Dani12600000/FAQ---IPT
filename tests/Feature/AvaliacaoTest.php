<?php

namespace Tests\Feature;

use App\Enums\MotivoAvaliacao;
use App\Models\Avaliacao;
use App\Models\Categoria;
use App\Models\Pergunta;
use App\Models\Servico;
use App\Models\Tema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvaliacaoTest extends TestCase
{
    use RefreshDatabase;

    private Pergunta $pergunta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pergunta = Pergunta::create([
            'pergunta' => 'Como renovo um empréstimo?',
            'slug' => 'como-renovo',
            'resposta' => '<p>Resposta de exemplo.</p>',
            'publicada' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function servicoResponsavel(array $dados = []): void
    {
        $servico = Servico::create(['nome' => 'Biblioteca', 'slug' => 'biblioteca', 'email' => 'biblioteca@example.com', ...$dados]);

        $this->pergunta->update(['servico_id' => $servico->id]);
    }

    public function test_a_pagina_da_pergunta_pergunta_se_foi_util(): void
    {
        $this->get('/p/como-renovo')
            ->assertSee('Esta resposta foi útil?')
            ->assertSee('action="'.url('/p/como-renovo/avaliacao').'"', false);
    }

    public function test_sem_javascript_grava_e_volta_com_agradecimento(): void
    {
        $this->from('/p/como-renovo')
            ->post('/p/como-renovo/avaliacao', ['util' => '1'])
            ->assertRedirect('/p/como-renovo');

        $this->assertDatabaseHas('avaliacoes', ['pergunta_id' => $this->pergunta->id, 'util' => true]);

        $this->get('/p/como-renovo')
            ->assertSee('Obrigado pela sua opinião.')
            ->assertDontSee('<button type="submit" name="util"', false);
    }

    public function test_sem_javascript_mostra_os_contactos_so_depois_de_um_nao(): void
    {
        $this->servicoResponsavel();

        $this->get('/p/como-renovo')->assertSee('data-avaliacao-ajuda hidden', false);

        $this->from('/p/como-renovo')->post('/p/como-renovo/avaliacao', ['util' => '1']);
        $this->get('/p/como-renovo')->assertSee('data-avaliacao-ajuda hidden', false);

        $this->from('/p/como-renovo')->post('/p/como-renovo/avaliacao', ['util' => '0']);
        $this->get('/p/como-renovo')
            ->assertSee('Precisa de mais ajuda?')
            ->assertSee('mailto:biblioteca@example.com', false)
            ->assertDontSee('data-avaliacao-ajuda hidden', false);
    }

    public function test_num_caminho_os_contactos_sao_os_do_servico_desse_caminho(): void
    {
        $this->servicoResponsavel();

        $outro = Servico::create(['nome' => 'Ação Social', 'slug' => 'acao-social', 'email' => 'social@example.com']);
        $categoria = Categoria::create(['nome' => 'Bolsas', 'slug' => 'bolsas']);
        $tema = Tema::create(['nome' => 'Candidatura', 'slug' => 'candidatura']);
        $outro->categorias()->save($categoria);
        $categoria->temas()->attach($tema);
        $tema->perguntas()->attach($this->pergunta);

        $this->get('/acao-social/bolsas/candidatura/como-renovo')
            ->assertSee('social@example.com')
            ->assertDontSee('biblioteca@example.com');
    }

    public function test_sem_contactos_nao_mostra_a_ajuda(): void
    {
        $this->servicoResponsavel(['email' => null]);

        $this->get('/p/como-renovo')->assertDontSee('Precisa de mais ajuda?');
    }

    public function test_com_javascript_grava_e_responde_em_json(): void
    {
        $this->postJson('/p/como-renovo/avaliacao', ['util' => false])
            ->assertCreated()
            ->assertJsonPath('mensagem', 'Obrigado. A sua opinião ajuda-nos a melhorar esta resposta.');

        $this->assertSame(0, Avaliacao::where('util', true)->count());
        $this->assertSame(1, Avaliacao::where('util', false)->count());
    }

    public function test_depois_de_um_nao_junta_o_motivo_e_a_sugestao_a_mesma_avaliacao(): void
    {
        $url = $this->postJson('/p/como-renovo/avaliacao', ['util' => false])->json('completar_url');

        $this->patchJson($url, ['motivo' => 'incompleta', 'comentario' => 'Faltam os prazos.'])
            ->assertOk()
            ->assertJsonPath('mensagem', 'Sugestão recebida, obrigado! É com ideias destas que as respostas melhoram.');

        $avaliacao = Avaliacao::sole();
        $this->assertFalse($avaliacao->util);
        $this->assertSame(MotivoAvaliacao::Incompleta, $avaliacao->motivo);
        $this->assertSame('Faltam os prazos.', $avaliacao->comentario);
    }

    public function test_depois_de_um_sim_nao_pergunta_mais_nada(): void
    {
        $this->postJson('/p/como-renovo/avaliacao', ['util' => true])->assertJsonPath('completar_url', null);

        $this->postJson('/p/como-renovo/avaliacao', ['util' => true, 'motivo' => 'outro'])->assertJsonValidationErrors('motivo');
    }

    public function test_so_completa_com_o_endereco_assinado_e_dentro_do_prazo(): void
    {
        $url = $this->postJson('/p/como-renovo/avaliacao', ['util' => false])->json('completar_url');
        $avaliacao = Avaliacao::sole();
        $outra = $this->pergunta->avaliacoes()->create(['util' => false]);

        $this->patchJson("/p/avaliacoes/{$avaliacao->id}", ['motivo' => 'outro'])->assertForbidden();
        // A assinatura de uma avaliação não serve para outra.
        $this->patchJson(str_replace("/{$avaliacao->id}?", "/{$outra->id}?", $url), ['motivo' => 'outro'])->assertForbidden();

        $this->travel(61)->minutes();
        $this->patchJson($url, ['motivo' => 'outro'])->assertForbidden();

        $this->assertSame(0, Avaliacao::whereNotNull('motivo')->count());
    }

    public function test_a_sugestao_precisa_de_um_motivo_valido_ou_de_texto(): void
    {
        $url = $this->postJson('/p/como-renovo/avaliacao', ['util' => false])->json('completar_url');

        $this->patchJson($url, ['motivo' => '', 'comentario' => ' '])->assertJsonValidationErrors(['motivo' => 'Escolha um motivo']);
        $this->patchJson($url, ['motivo' => 'inventado'])->assertJsonValidationErrors('motivo');
        $this->patchJson($url, ['comentario' => str_repeat('a', 501)])->assertJsonValidationErrors('comentario');
        $this->patchJson($url, ['comentario' => 'Só texto.'])->assertOk();
    }

    public function test_sem_javascript_o_segundo_passo_aparece_na_pagina_e_mostra_os_erros(): void
    {
        $passo2 = 'data-avaliacao-sugestao hidden';

        $this->get('/p/como-renovo')->assertSee($passo2, false);

        $this->from('/p/como-renovo')->post('/p/como-renovo/avaliacao', ['util' => '0']);
        $url = session('avaliacao.completar_url');
        $this->get('/p/como-renovo')
            ->assertDontSee($passo2, false)
            ->assertSee('action="'.e($url).'"', false);

        // Enviado vazio: volta ao mesmo passo, com o erro.
        $this->from('/p/como-renovo')->patch($url)->assertRedirect('/p/como-renovo');
        $this->get('/p/como-renovo')
            ->assertSee('role="alert"', false)
            ->assertSee('>Escolha um motivo ou escreva uma sugestão.</p>', false)
            ->assertDontSee($passo2, false);

        $this->from('/p/como-renovo')->patch($url, ['motivo' => 'confusa'])->assertRedirect('/p/como-renovo');
        $this->get('/p/como-renovo')
            ->assertSee('Sugestão recebida, obrigado!')
            ->assertDontSee('data-avaliacao-sugestao', false);
        $this->assertSame(MotivoAvaliacao::Confusa, Avaliacao::sole()->motivo);
    }

    public function test_apaga_o_texto_das_sugestoes_antigas_mas_guarda_o_resto(): void
    {
        config(['faq.comentarios_meses_a_guardar' => 12]);

        $antiga = $this->pergunta->avaliacoes()->make(['util' => false, 'motivo' => 'outro', 'comentario' => 'Antiga']);
        $antiga->created_at = now()->subMonths(13);
        $antiga->save();
        $recente = $this->pergunta->avaliacoes()->create(['util' => false, 'comentario' => 'Recente']);

        $this->assertSame(1, Avaliacao::apagarComentariosAntigos());
        $this->assertNull($antiga->fresh()->comentario);
        $this->assertSame(MotivoAvaliacao::Outro, $antiga->fresh()->motivo);
        $this->assertSame('Recente', $recente->fresh()->comentario);
    }

    public function test_so_aceita_sim_ou_nao(): void
    {
        $this->postJson('/p/como-renovo/avaliacao', ['util' => 'talvez'])->assertUnprocessable();
        $this->postJson('/p/como-renovo/avaliacao', [])->assertUnprocessable();

        $this->assertSame(0, Avaliacao::count());
    }

    public function test_nao_se_avaliam_perguntas_por_publicar(): void
    {
        $this->pergunta->update(['publicada' => false]);

        $this->postJson('/p/como-renovo/avaliacao', ['util' => true])->assertNotFound();
    }

    public function test_limita_as_avaliacoes_por_minuto_com_o_valor_da_configuracao(): void
    {
        config(['faq.limites.avaliacoes_por_minuto' => 2]);

        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/p/como-renovo/avaliacao', ['util' => true])->assertCreated();
        }

        $this->postJson('/p/como-renovo/avaliacao', ['util' => true])->assertTooManyRequests();
        $this->assertSame(2, Avaliacao::count());
    }

    public function test_nao_cria_cookies_alem_dos_tecnicos_do_laravel(): void
    {
        $cookies = collect($this->get('/p/como-renovo')->headers->getCookies())->map->getName();

        $this->assertEqualsCanonicalizing([config('session.cookie'), 'XSRF-TOKEN'], $cookies->all());
    }
}
