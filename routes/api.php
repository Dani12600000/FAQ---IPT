<?php

use App\Http\Controllers\Api\AvaliacaoController;
use App\Http\Controllers\Api\PerguntaController;
use App\Http\Controllers\Api\PesquisaController;
use App\Http\Controllers\Api\ServicoController;
use Illuminate\Support\Facades\Route;

/*
| API JSON pública (prefixo /api). Só devolve conteúdo ativo/publicado. É de leitura, com uma
| exceção: recebe o feedback às respostas ("Esta resposta foi útil?").
| Os sites que a podem chamar a partir do browser configuram-se em CORS_ALLOWED_ORIGINS.
*/

Route::middleware('throttle:api')->name('api.')->group(function () {
    Route::get('/servicos', [ServicoController::class, 'index'])->name('servicos.index');
    Route::get('/servicos/{servico}', [ServicoController::class, 'show'])->name('servicos.show');
    Route::get('/perguntas/{pergunta}', [PerguntaController::class, 'show'])->name('perguntas.show');
    Route::get('/pesquisa', PesquisaController::class)->name('pesquisa');
    Route::get('/avaliacoes/motivos', [AvaliacaoController::class, 'motivos'])->name('avaliacoes.motivos');
});

// Escrita: com o limite das avaliações, mais baixo do que o de leitura (ver config/faq.php).
Route::middleware('throttle:avaliacoes')->name('api.')->group(function () {
    Route::post('/perguntas/{pergunta}/avaliacoes', [AvaliacaoController::class, 'store'])->name('avaliacoes.store');
    // Só com o URL assinado devolvido em completar_url (ver Avaliacao::urlParaCompletar).
    Route::patch('/avaliacoes/{avaliacao}', [AvaliacaoController::class, 'update'])
        ->middleware('signed:relative')
        ->name('avaliacoes.completar');
});
