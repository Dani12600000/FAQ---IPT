<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PerguntaResource;
use App\Models\Servico;
use App\Services\PesquisaFaq;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Pesquisa', weight: 3)]
class PesquisaController extends Controller
{
    /**
     * Pesquisar perguntas
     *
     * Perguntas publicadas que contêm todas as palavras do termo, na pergunta ou na
     * resposta (no máximo 20). Com menos de 2 caracteres devolve uma lista vazia.
     * Com `servico`, só devolve perguntas que aparecem nesse serviço (num tema ativo
     * de uma categoria ativa do serviço).
     *
     * VERSÃO 0 (tipos de pessoa desativados): com `tipo_pessoa`, a resposta de cada
     * resultado é a desse tipo; sem resposta própria, ou sem o parâmetro, é usada a
     * resposta geral (a de visitante).
     *
     * Só fica registada nas estatísticas com `registar=1`, para quem usar a API numa
     * pesquisa enquanto se escreve não gravar pedaços de palavras.
     *
     * @throws ModelNotFoundException se o serviço indicado não existir ou estiver inativo.
     */
    #[QueryParameter('q', description: 'Termo a pesquisar (mínimo 2 caracteres).', type: 'string', example: 'renovar empréstimo')]
    #[QueryParameter('servico', description: 'Slug de um serviço ativo: só devolve perguntas que aparecem nesse serviço.', type: 'string', example: 'biblioteca')]
    // VERSÃO 0: #[QueryParameter('tipo_pessoa',description: 'Slug de um tipo de pessoa ativo. Sem resposta para ele, usa a resposta geral.', type: 'string', example: 'aluno')]
    #[QueryParameter('lang', description: 'Língua do conteúdo: `pt` (por omissão) ou `en`. O que ainda não estiver traduzido vem em português.', type: 'string', example: 'en')]
    #[QueryParameter('registar', description: 'Com `1`, grava a pesquisa nas estatísticas do backoffice.', type: 'boolean', default: false)]
    public function __invoke(Request $request, PesquisaFaq $pesquisa): AnonymousResourceCollection
    {
        $validado = $request->validate([
            'servico' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $slug = $validado['servico'] ?? null;
        $servico = filled($slug)
            ? Servico::ativos()->where('slug', $slug)->firstOrFail()
            : null;

        $termo = $pesquisa->normalizar($request->query('q'));
        $resultados = $pesquisa->resultados($termo, $servico);

        if ($request->boolean('registar')) {
            $pesquisa->registar($termo, $resultados->count());
        }

        return PerguntaResource::collection($resultados)->additional([
            'termo' => $termo,
            'total' => $resultados->count(),
            'minimo' => PesquisaFaq::MINIMO,
        ]);
    }
}
