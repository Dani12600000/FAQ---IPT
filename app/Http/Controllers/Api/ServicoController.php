<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServicoResource;
use App\Models\Servico;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Os atributos #[Group], #[PathParameter], ... e os comentários dos métodos alimentam a
// documentação da API em /docs/api (gerada pelo Scramble).
#[Group('Serviços', weight: 1)]
class ServicoController extends Controller
{
    /**
     * Listar serviços
     *
     * Serviços ativos, pela ordem da página inicial. Não inclui as categorias:
     * para a árvore completa de um serviço, usar `GET /servicos/{servico}`.
     */
    #[QueryParameter('lang', description: 'Língua do conteúdo: `pt` (por omissão) ou `en`. O que ainda não estiver traduzido vem em português.', type: 'string', example: 'en')]
    public function index(): AnonymousResourceCollection
    {
        return ServicoResource::collection(Servico::ativos()->orderBy('ordem')->get());
    }

    /**
     * Árvore de um serviço
     *
     * Árvore completa: categorias → temas → perguntas, só com o que está
     * ativo/publicado e pela ordem definida em cada nível (campo `ordem`).
     *
     * VERSÃO 0 (tipos de pessoa desativados): com `tipo_pessoa`, cada pergunta usa a
     * resposta desse tipo; sem resposta própria, ou sem o parâmetro, usa a resposta
     * geral (a de visitante).
     *
     * @throws ModelNotFoundException se o serviço não existir ou estiver inativo.
     */
    #[PathParameter('servico', description: 'Slug do serviço.', example: 'biblioteca')]
    // VERSÃO 0: #[QueryParameter('tipo_pessoa',description: 'Slug de um tipo de pessoa ativo. Sem resposta para ele, usa a resposta geral.', type: 'string', example: 'aluno')]
    #[QueryParameter('lang', description: 'Língua do conteúdo: `pt` (por omissão) ou `en`. O que ainda não estiver traduzido vem em português.', type: 'string', example: 'en')]
    public function show(string $servico): ServicoResource
    {
        $servico = Servico::ativos()
            ->where('slug', $servico)
            ->with(['categorias' => fn (HasMany $categorias) => $categorias
                ->ativas()
                ->with(['temas' => fn (BelongsToMany $temas) => $temas
                    ->ativos()
                    ->with(['perguntas' => fn (BelongsToMany $perguntas) => $perguntas->publicadas()->with(['ultimaVersao'])]), // VERSÃO 0: 'respostasPorTipo.tipo'
                ]),
            ])
            ->firstOrFail();

        return new ServicoResource($servico);
    }
}
