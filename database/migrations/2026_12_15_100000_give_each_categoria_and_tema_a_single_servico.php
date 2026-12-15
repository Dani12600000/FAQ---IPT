<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * As categorias e os temas passam a ser de um só serviço (só as perguntas são partilhadas).
 *
 * O que estava partilhado é separado: cada serviço fica com a sua cópia das categorias e dos
 * temas que já usava, com os mesmos slugs e as mesmas perguntas. No site, os endereços e o
 * que aparece em cada serviço não mudam.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            // Posição da categoria dentro do serviço (antes estava em servico_categoria).
            $table->unsignedInteger('ordem')->default(0)->after('descricao_en');
        });

        // O slug só tem de ser único dentro do serviço: o endereço é /{servico}/{categoria}/{tema}.
        foreach (['categorias', 'temas'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropUnique(['slug']);
                $table->unique(['servico_id', 'slug']);
            });
        }

        DB::transaction(function (): void {
            $this->separarCategorias();
            $this->separarTemas();
        });

        Schema::drop('servico_categoria');
    }

    /**
     * Reverse the migrations.
     *
     * As cópias mantêm-se (não se voltam a juntar) e os slugs repetidos ganham o id no fim.
     */
    public function down(): void
    {
        Schema::create('servico_categoria', function (Blueprint $table) {
            $table->foreignId('servico_id')->constrained('servicos')->cascadeOnDelete();
            $table->foreignId('categoria_id')->constrained('categorias')->cascadeOnDelete();
            $table->unsignedInteger('ordem')->default(0);

            $table->primary(['servico_id', 'categoria_id']);
        });

        DB::table('servico_categoria')->insertUsing(
            ['servico_id', 'categoria_id', 'ordem'],
            DB::table('categorias')->whereNotNull('servico_id')->select('servico_id', 'id', 'ordem'),
        );

        foreach (['categorias', 'temas'] as $tabela) {
            $vistos = [];

            foreach (DB::table($tabela)->orderBy('id')->get(['id', 'slug']) as $registo) {
                if (isset($vistos[$registo->slug])) {
                    DB::table($tabela)->where('id', $registo->id)->update(['slug' => "{$registo->slug}-{$registo->id}"]);
                }

                $vistos[$registo->slug] = true;
            }

            // O MySQL precisa de um índice em servico_id para a chave estrangeira.
            if (! Schema::hasIndex($tabela, ['servico_id'])) {
                Schema::table($tabela, fn (Blueprint $table) => $table->index('servico_id'));
            }

            Schema::table($tabela, function (Blueprint $table) {
                $table->dropUnique(['servico_id', 'slug']);
                $table->unique('slug');
            });
        }

        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn('ordem');
        });
    }

    /**
     * A categoria fica com o serviço responsável, se ele a usava, ou com o primeiro que a usava.
     * Os outros recebem uma cópia, ligada aos mesmos temas (separados a seguir).
     */
    private function separarCategorias(): void
    {
        foreach (DB::table('categorias')->orderBy('id')->get() as $categoria) {
            $ligacoes = DB::table('servico_categoria')
                ->join('servicos', 'servicos.id', '=', 'servico_categoria.servico_id')
                ->where('categoria_id', $categoria->id)
                ->orderBy('servicos.ordem')
                ->get(['servico_categoria.servico_id', 'servico_categoria.ordem'])
                ->sortBy(fn (object $ligacao): bool => (int) $ligacao->servico_id !== (int) $categoria->servico_id)
                ->values();

            if ($ligacoes->isEmpty()) {
                // Não aparecia em nenhum serviço: fica inativa, para não passar a aparecer sozinha.
                DB::table('categorias')->where('id', $categoria->id)->update(['ativo' => false]);

                continue;
            }

            DB::table('categorias')->where('id', $categoria->id)->update([
                'servico_id' => $ligacoes[0]->servico_id,
                'ordem' => $ligacoes[0]->ordem,
            ]);

            foreach ($ligacoes->skip(1) as $ligacao) {
                $copia = $this->copiar('categorias', $categoria, ['servico_id' => $ligacao->servico_id, 'ordem' => $ligacao->ordem]);
                $this->copiarLigacoes('categoria_tema', 'categoria_id', $categoria->id, $copia);
            }
        }
    }

    /**
     * O mesmo para os temas, conforme os serviços das categorias onde aparecem.
     */
    private function separarTemas(): void
    {
        foreach (DB::table('temas')->orderBy('id')->get() as $tema) {
            $servicos = DB::table('categoria_tema')
                ->join('categorias', 'categorias.id', '=', 'categoria_tema.categoria_id')
                ->join('servicos', 'servicos.id', '=', 'categorias.servico_id')
                ->where('tema_id', $tema->id)
                ->orderBy('servicos.ordem')
                ->pluck('servicos.id')
                ->unique()
                ->sortBy(fn (int $servico): bool => $servico !== (int) $tema->servico_id)
                ->values();

            if ($servicos->isEmpty()) {
                continue;
            }

            DB::table('temas')->where('id', $tema->id)->update(['servico_id' => $servicos[0]]);

            foreach ($servicos->skip(1) as $servico) {
                $copia = $this->copiar('temas', $tema, ['servico_id' => $servico]);
                $this->copiarLigacoes('tema_pergunta', 'tema_id', $tema->id, $copia);

                DB::table('categoria_tema')
                    ->where('tema_id', $tema->id)
                    ->whereIn('categoria_id', DB::table('categorias')->where('servico_id', $servico)->pluck('id'))
                    ->update(['tema_id' => $copia]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $alteracoes
     */
    private function copiar(string $tabela, object $registo, array $alteracoes): int
    {
        return DB::table($tabela)->insertGetId([
            ...collect((array) $registo)->except('id')->all(),
            ...$alteracoes,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Liga a cópia ao mesmo que o original, pela mesma ordem.
     */
    private function copiarLigacoes(string $tabela, string $coluna, int $original, int $copia): void
    {
        foreach (DB::table($tabela)->where($coluna, $original)->get() as $ligacao) {
            DB::table($tabela)->insert([...(array) $ligacao, $coluna => $copia]);
        }
    }
};
