<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Pergunta;
use App\Models\Servico;
use App\Models\Tema;
use Database\Seeders\ConteudoExemploSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConteudoExemploSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_pode_correr_varias_vezes_sem_duplicar(): void
    {
        $this->seed(ConteudoExemploSeeder::class);
        $this->seed(ConteudoExemploSeeder::class);

        $this->assertSame(4, Servico::count());
        $this->assertSame(14, Categoria::count());
        $this->assertSame(21, Tema::count());
        $this->assertSame(22, Pergunta::count());
    }

    public function test_todas_as_respostas_dizem_que_sao_exemplo(): void
    {
        $this->seed(ConteudoExemploSeeder::class);

        Pergunta::all()->each(fn (Pergunta $pergunta) => $this->assertStringStartsWith(
            '<p><strong>Resposta de exemplo:</strong>',
            $pergunta->resposta,
            "A pergunta \"{$pergunta->pergunta}\" não começa por \"Resposta de exemplo:\".",
        ));
    }

    public function test_demonstra_ligacoes_partilhadas_e_ordem(): void
    {
        $this->seed(ConteudoExemploSeeder::class);

        // Cada serviço tem a sua categoria, mesmo com o mesmo nome; a pergunta é a mesma em vários temas.
        $this->assertSame(2, Categoria::where('slug', 'propinas-e-pagamentos')->distinct()->count('servico_id'));
        $this->assertGreaterThan(1, Pergunta::firstWhere('slug', 'posso-pagar-as-propinas-em-prestacoes')->temas()->count());

        // A pergunta é a 2.ª num tema e a 3.ª noutro.
        $this->assertSame('posso-pagar-as-propinas-em-prestacoes', Tema::firstWhere('slug', 'pagamento-de-propinas')->perguntas[1]->slug);
        $this->assertSame('posso-pagar-as-propinas-em-prestacoes', Tema::firstWhere('slug', 'isencoes-e-reducoes')->perguntas[2]->slug);
    }

    public function test_os_servicos_ficam_pela_ordem_definida(): void
    {
        $this->seed(ConteudoExemploSeeder::class);

        $this->assertSame(
            ['servicos-academicos' => 1, 'acao-social' => 2, 'biblioteca' => 3, 'internacional' => 4],
            Servico::orderBy('ordem')->pluck('ordem', 'slug')->all(),
        );
    }

    public function test_inclui_um_rascunho_sem_tema(): void
    {
        $this->seed(ConteudoExemploSeeder::class);

        $rascunhos = Pergunta::where('publicada', false)->doesntHave('temas')->pluck('slug');

        $this->assertSame(['existe-epoca-especial-de-exames'], $rascunhos->all());
    }

    public function test_todo_o_conteudo_tem_servico_responsavel_e_ha_reutilizacao(): void
    {
        $this->seed(ConteudoExemploSeeder::class);

        $this->assertSame(0, Categoria::whereNull('servico_id')->count());
        $this->assertSame(0, Tema::whereNull('servico_id')->count());
        $this->assertSame(0, Pergunta::whereNull('servico_id')->count());

        // Uma pergunta dos Serviços Académicos usada num tema da Ação Social.
        $pergunta = Pergunta::firstWhere('slug', 'a-bolsa-de-estudo-cobre-a-propina');
        $this->assertSame('servicos-academicos', $pergunta->servico->slug);
        $this->assertTrue($pergunta->temas->contains(fn (Tema $tema) => $tema->servico->slug === 'acao-social'));
    }

    public function test_cada_tema_so_aparece_em_categorias_do_seu_servico(): void
    {
        $this->seed(ConteudoExemploSeeder::class);

        Tema::with('categorias')->get()->each(fn (Tema $tema) => $this->assertSame(
            [$tema->servico_id],
            $tema->categorias->pluck('servico_id')->unique()->values()->all(),
        ));
    }

    public function test_cada_pergunta_comeca_com_a_versao_1(): void
    {
        $this->seed(ConteudoExemploSeeder::class);
        $this->seed(ConteudoExemploSeeder::class);

        // Correr outra vez sem mudar o texto não cria versões novas.
        Pergunta::all()->each(fn (Pergunta $pergunta) => $this->assertSame([1], $pergunta->versoes()->pluck('numero')->all()));
    }
}
