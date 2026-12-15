<?php

namespace Tests\Feature;

use App\Models\Pergunta;
use App\Models\Servico;
use App\Models\Tema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrdemLigacoesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mesma_pergunta_pode_ter_ordem_diferente_em_cada_tema(): void
    {
        $propinas = Tema::create(['nome' => 'Propinas', 'slug' => 'propinas']);
        $bolsas = Tema::create(['nome' => 'Bolsas', 'slug' => 'bolsas']);

        $prazo = $this->pergunta('Qual é o prazo?', 'qual-e-o-prazo');
        $pagar = $this->pergunta('Como pago?', 'como-pago');

        $propinas->perguntas()->attach([
            $pagar->id => ['ordem' => 2],
            $prazo->id => ['ordem' => 1],
        ]);
        $bolsas->perguntas()->attach([
            $prazo->id => ['ordem' => 2],
            $pagar->id => ['ordem' => 1],
        ]);

        $this->assertSame(['qual-e-o-prazo', 'como-pago'], $propinas->perguntas->pluck('slug')->all());
        $this->assertSame(['como-pago', 'qual-e-o-prazo'], $bolsas->perguntas->pluck('slug')->all());
    }

    public function test_categorias_e_temas_seguem_a_ordem_definida(): void
    {
        $servico = Servico::create(['nome' => 'Serviços Académicos', 'slug' => 'servicos-academicos']);
        $matriculas = $servico->categorias()->create(['nome' => 'Matrículas', 'slug' => 'matriculas', 'ordem' => 2]);
        $servico->categorias()->create(['nome' => 'Certidões', 'slug' => 'certidoes', 'ordem' => 1]);
        // Sem ordem indicada, vai para o fim da lista do serviço.
        $servico->categorias()->create(['nome' => 'Propinas', 'slug' => 'propinas']);

        $prazos = Tema::create(['nome' => 'Prazos', 'slug' => 'prazos']);
        $documentos = Tema::create(['nome' => 'Documentos', 'slug' => 'documentos']);
        $matriculas->temas()->attach([
            $prazos->id => ['ordem' => 2],
            $documentos->id => ['ordem' => 1],
        ]);

        $this->assertSame(['certidoes', 'matriculas', 'propinas'], $servico->categorias->pluck('slug')->all());
        $this->assertSame(['documentos', 'prazos'], $matriculas->temas->pluck('slug')->all());
        $this->assertSame(2, $matriculas->temas->last()->pivot->ordem);
    }

    public function test_um_item_ligado_sem_ordem_vai_para_o_fim_da_lista(): void
    {
        $tema = Tema::create(['nome' => 'Propinas', 'slug' => 'propinas']);
        $primeira = $this->pergunta('Primeira?', 'primeira');
        $segunda = $this->pergunta('Segunda?', 'segunda');
        $tema->perguntas()->attach($primeira, ['ordem' => 5]);

        // Ligada a partir da própria pergunta, como no backoffice.
        $segunda->temas()->sync([$tema->id]);

        $this->assertSame(['primeira', 'segunda'], $tema->perguntas()->pluck('slug')->all());
        $this->assertSame(6, $tema->perguntas()->firstWhere('slug', 'segunda')->pivot->ordem);
    }

    public function test_um_servico_novo_vai_para_o_fim_da_lista(): void
    {
        Servico::create(['nome' => 'Biblioteca', 'slug' => 'biblioteca', 'ordem' => 3]);
        $novo = Servico::create(['nome' => 'Internacional', 'slug' => 'internacional']);

        $this->assertSame(4, $novo->ordem);
    }

    public function test_as_relacoes_inversas_mostram_onde_cada_item_aparece(): void
    {
        $pergunta = $this->pergunta('Como peço uma certidão?', 'como-peco-uma-certidao');
        $temaA = Tema::create(['nome' => 'Certidões', 'slug' => 'certidoes']);
        $temaB = Tema::create(['nome' => 'Diplomados', 'slug' => 'diplomados']);
        $temaA->perguntas()->attach($pergunta, ['ordem' => 1]);
        $temaB->perguntas()->attach($pergunta, ['ordem' => 3]);

        $this->assertEqualsCanonicalizing(['certidoes', 'diplomados'], $pergunta->temas->pluck('slug')->all());
    }

    private function pergunta(string $texto, string $slug): Pergunta
    {
        return Pergunta::create([
            'pergunta' => $texto,
            'slug' => $slug,
            'resposta' => '<p>Resposta de exemplo.</p>',
            'publicada' => true,
        ]);
    }
}
