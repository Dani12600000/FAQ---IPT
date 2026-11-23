<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Uma resposta alternativa por pergunta e tipo de pessoa. A resposta geral
        // continua em perguntas.resposta e é usada quando não há uma específica.
        Schema::create('pergunta_tipo_pessoa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pergunta_id')->constrained('perguntas')->cascadeOnDelete();
            $table->foreignId('tipo_pessoa_id')->constrained('tipo_pessoas')->cascadeOnDelete();
            $table->longText('resposta');
            // Cópia sem HTML para a pesquisa encontrar também estas respostas.
            $table->longText('resposta_texto')->nullable();
            $table->timestamps();

            $table->unique(['pergunta_id', 'tipo_pessoa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pergunta_tipo_pessoa');
    }
};
