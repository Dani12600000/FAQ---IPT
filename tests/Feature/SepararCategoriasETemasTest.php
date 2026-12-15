<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Servico;
use App\Models\Tema;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * A migração que separa as categorias e os temas partilhados: no site, cada serviço tem de
 * ficar com o mesmo conteúdo, nos mesmos endereços.
 */
class SepararCategoriasETemasTest extends TestCase
{
    use DatabaseMigrations;

    private const MIGRACAO = 'database/migrations/2026_12_15_100000_give_each_categoria_and_tema_a_single_servico.php';

    public function test_separa_o_que_estava_partilhado_sem_mudar_o_site(): void
    {
        $this->artisan('migrate:rollback', ['--path' => self::MIGRACAO])->assertSuccessful();
        $this->assertTrue(Schema::hasTable('servico_categoria'));

        foreach ([1 => 'academicos', 2 => 'internacional', 3 => 'cis'] as $id => $slug) {
            DB::table('servicos')->insert(['id' => $id, 'nome' => $slug, 'slug' => $slug, 'ordem' => $id, 'ativo' => true]);
        }

        DB::table('categorias')->insert([
            ['id' => 1, 'servico_id' => 1, 'nome' => 'Matrículas', 'slug' => 'matriculas', 'ativo' => true],
            // É dos académicos, mas só o CIS a usa (o caso real da categoria "Candidaturas").
            ['id' => 2, 'servico_id' => 1, 'nome' => 'Candidaturas', 'slug' => 'candidaturas', 'ativo' => true],
            ['id' => 3, 'servico_id' => 2, 'nome' => 'Mobilidade', 'slug' => 'mobilidade', 'ativo' => true],
            ['id' => 4, 'servico_id' => 1, 'nome' => 'Solta', 'slug' => 'solta', 'ativo' => true],
        ]);
        DB::table('temas')->insert([
            ['id' => 1, 'servico_id' => 1, 'nome' => 'Primeira matrícula', 'slug' => 'primeira-matricula', 'ativo' => true],
            ['id' => 2, 'servico_id' => 1, 'nome' => 'Estrangeiros', 'slug' => 'estrangeiros', 'ativo' => true],
        ]);
        DB::table('perguntas')->insert([
            ['id' => 1, 'servico_id' => 1, 'pergunta' => 'A?', 'slug' => 'a', 'resposta' => '<p>A</p>', 'resposta_texto' => 'A', 'publicada' => true],
            ['id' => 2, 'servico_id' => 1, 'pergunta' => 'B?', 'slug' => 'b', 'resposta' => '<p>B</p>', 'resposta_texto' => 'B', 'publicada' => true],
        ]);
        foreach ([[1, 1, 1], [2, 3, 1], [2, 1, 2], [3, 2, 1]] as [$servico, $categoria, $ordem]) {
            DB::table('servico_categoria')->insert(['servico_id' => $servico, 'categoria_id' => $categoria, 'ordem' => $ordem]);
        }
        foreach ([[1, 1, 1], [1, 2, 2], [2, 1, 2], [2, 2, 1], [3, 2, 1]] as [$categoria, $tema, $ordem]) {
            DB::table('categoria_tema')->insert(['categoria_id' => $categoria, 'tema_id' => $tema, 'ordem' => $ordem]);
        }
        foreach ([[1, 1, 2], [1, 2, 1], [2, 2, 1]] as [$tema, $pergunta, $ordem]) {
            DB::table('tema_pergunta')->insert(['tema_id' => $tema, 'pergunta_id' => $pergunta, 'ordem' => $ordem]);
        }

        $this->artisan('migrate', ['--path' => self::MIGRACAO])->assertSuccessful();

        $this->assertFalse(Schema::hasTable('servico_categoria'));
        $this->assertSame([
            'academicos' => ['matriculas' => ['primeira-matricula' => ['b', 'a'], 'estrangeiros' => ['b']]],
            'internacional' => [
                'mobilidade' => ['estrangeiros' => ['b']],
                'matriculas' => ['primeira-matricula' => ['b', 'a'], 'estrangeiros' => ['b']],
            ],
            'cis' => ['candidaturas' => ['estrangeiros' => ['b'], 'primeira-matricula' => ['b', 'a']]],
        ], $this->site());

        // O tema usado em duas categorias do Internacional é um só, e cada tema é do serviço da categoria.
        $this->assertSame(1, Tema::where('servico_id', 2)->where('slug', 'estrangeiros')->count());
        Tema::with('categorias')->get()->each(fn (Tema $tema) => $tema->categorias->each(
            fn (Categoria $categoria) => $this->assertSame($categoria->servico_id, $tema->servico_id),
        ));
        // Os originais ficam com quem já era responsável; o que não aparecia continua sem aparecer.
        $this->assertSame(1, Categoria::find(1)->servico_id);
        $this->assertFalse(Categoria::find(4)->ativo);
        // As perguntas não são copiadas.
        $this->assertSame(2, DB::table('perguntas')->count());
    }

    /**
     * @return array<string, array<string, array<string, array<int, string>>>>
     */
    private function site(): array
    {
        return Servico::orderBy('ordem')->get()->mapWithKeys(fn (Servico $servico) => [
            $servico->slug => $servico->categorias()->ativas()->get()->mapWithKeys(fn (Categoria $categoria) => [
                $categoria->slug => $categoria->temas()->get()->mapWithKeys(fn (Tema $tema) => [
                    $tema->slug => $tema->perguntas()->pluck('slug')->all(),
                ])->all(),
            ])->all(),
        ])->all();
    }
}
