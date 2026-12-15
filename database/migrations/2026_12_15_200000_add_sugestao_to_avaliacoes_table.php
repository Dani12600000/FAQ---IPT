<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('avaliacoes', function (Blueprint $table) {
            // Só para quem responde "Não": o que falhou (ver App\Enums\MotivoAvaliacao) e
            // uma sugestão escrita. Ambos opcionais.
            $table->string('motivo', 30)->nullable()->after('util');
            $table->string('comentario', 500)->nullable()->after('motivo');
            // Quando alguém da equipa deu a sugestão por tratada no backoffice.
            $table->timestamp('tratada_em')->nullable()->after('comentario');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('avaliacoes', function (Blueprint $table) {
            $table->dropColumn(['motivo', 'comentario', 'tratada_em']);
        });
    }
};
