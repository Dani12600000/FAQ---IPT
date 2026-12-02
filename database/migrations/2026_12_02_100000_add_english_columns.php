<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Versão em inglês.
     *
     * O português continua nas colunas que já existem; o inglês fica numa coluna irmã
     * com o sufixo _en (nome_en, resposta_en...). Todas são opcionais: sem tradução, o
     * site e a API em inglês mostram o texto em português (ver App\Models\Concerns\Traduzivel).
     *
     * Para acrescentar outra língua no futuro basta repetir o padrão (_es, _fr...) e
     * acrescentá-la a config/faq.php.
     */
    public function up(): void
    {
        Schema::table('servicos', function (Blueprint $table) {
            $table->string('nome_en')->nullable()->after('nome');
            $table->text('descricao_en')->nullable()->after('descricao');
            $table->string('horario_en')->nullable()->after('horario');
        });

        foreach (['categorias', 'temas'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->string('nome_en')->nullable()->after('nome');
                $table->text('descricao_en')->nullable()->after('descricao');
            });
        }

        Schema::table('tipo_pessoas', function (Blueprint $table) {
            $table->string('nome_en')->nullable()->after('nome');
        });

        Schema::table('perguntas', function (Blueprint $table) {
            $table->string('pergunta_en')->nullable()->after('pergunta');
            $table->longText('resposta_en')->nullable()->after('resposta_texto');
            // Cópia sem HTML para a pesquisa, tal como resposta_texto.
            $table->longText('resposta_texto_en')->nullable()->after('resposta_en');
        });

        Schema::table('pergunta_tipo_pessoa', function (Blueprint $table) {
            $table->longText('resposta_en')->nullable()->after('resposta_texto');
            $table->longText('resposta_texto_en')->nullable()->after('resposta_en');
        });

        // O histórico guarda também o texto em inglês.
        Schema::table('pergunta_versoes', function (Blueprint $table) {
            $table->string('pergunta_en')->nullable()->after('resposta');
            $table->longText('resposta_en')->nullable()->after('pergunta_en');
        });

        // Língua em que a pesquisa foi feita, para o painel mostrar o que falta em cada uma.
        Schema::table('pesquisas', function (Blueprint $table) {
            $table->string('idioma', 5)->default('pt')->after('resultados');
        });
    }

    public function down(): void
    {
        Schema::table('pesquisas', fn (Blueprint $table) => $table->dropColumn('idioma'));
        Schema::table('pergunta_versoes', fn (Blueprint $table) => $table->dropColumn(['pergunta_en', 'resposta_en']));
        Schema::table('pergunta_tipo_pessoa', fn (Blueprint $table) => $table->dropColumn(['resposta_en', 'resposta_texto_en']));
        Schema::table('perguntas', fn (Blueprint $table) => $table->dropColumn(['pergunta_en', 'resposta_en', 'resposta_texto_en']));
        Schema::table('tipo_pessoas', fn (Blueprint $table) => $table->dropColumn('nome_en'));

        foreach (['categorias', 'temas'] as $tabela) {
            Schema::table($tabela, fn (Blueprint $table) => $table->dropColumn(['nome_en', 'descricao_en']));
        }

        Schema::table('servicos', fn (Blueprint $table) => $table->dropColumn(['nome_en', 'descricao_en', 'horario_en']));
    }
};
