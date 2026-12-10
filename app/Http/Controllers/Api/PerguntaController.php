<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PerguntaResource;
use App\Models\Pergunta;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[Group('Perguntas', weight: 2)]
class PerguntaController extends Controller
{
    /**
     * Ver uma pergunta
     *
     * A pergunta, a resposta (em HTML e em texto simples) e todos os caminhos
     * (serviço → categoria → tema) onde aparece no site.
     *
     * VERSÃO 0 (tipos de pessoa desativados): com `tipo_pessoa`, a resposta é a desse
     * tipo. Sem ele, ou quando o tipo não tem resposta própria, é devolvida a resposta
     * geral (a de visitante). O mapa `respostas_por_tipo` inclui sempre todas as
     * respostas disponíveis.
     *
     * @throws ModelNotFoundException se a pergunta não existir ou não estiver publicada.
     */
    #[PathParameter('pergunta', description: 'Slug da pergunta.', example: 'como-renovo-um-emprestimo')]
    // VERSÃO 0: #[QueryParameter('tipo_pessoa',description: 'Slug de um tipo de pessoa ativo. Sem resposta para ele, usa a resposta geral.', type: 'string', example: 'aluno')]
    #[QueryParameter('lang', description: 'Língua do conteúdo: `pt` (por omissão) ou `en`. O que ainda não estiver traduzido vem em português.', type: 'string', example: 'en')]
    public function show(string $pergunta): PerguntaResource
    {
        return new PerguntaResource(Pergunta::publicadas()
            ->where('slug', $pergunta)
            // VERSÃO 0: ->with('respostasPorTipo.tipo')
            ->firstOrFail());
    }
}
