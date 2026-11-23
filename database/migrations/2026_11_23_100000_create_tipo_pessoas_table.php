<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tipos de pessoas a quem uma pergunta pode ter uma resposta específica
        // (aluno, docente, funcionário, ...). Podem ser criados no backoffice.
        // "Visitante" não é um tipo: é a resposta geral da pergunta.
        Schema::create('tipo_pessoas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipo_pessoas');
    }
};
