<?php

namespace App\Http\Controllers\Api;

use App\Enums\MotivoAvaliacao;
use App\Http\Controllers\Controller;
use App\Http\Requests\AvaliarRequest;
use App\Http\Requests\CompletarAvaliacaoRequest;
use App\Http\Resources\AvaliacaoResource;
use App\Models\Avaliacao;
use App\Models\Pergunta;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

#[Group('Avaliações', description: 'Feedback às respostas ("Esta resposta foi útil?"). É anónimo: não envie nem peça dados pessoais.', weight: 4)]
class AvaliacaoController extends Controller
{
    /**
     * Listar motivos
     *
     * Os motivos que se podem escolher quando uma resposta não foi útil, com o texto a
     * mostrar, para quem fizer o seu próprio formulário.
     */
    #[QueryParameter('lang', description: 'Língua dos textos: `pt` (por omissão) ou `en`.', type: 'string', example: 'en')]
    public function motivos(): JsonResponse
    {
        return response()->json([
            'data' => array_map(fn (MotivoAvaliacao $motivo): array => [
                'valor' => $motivo->value,
                'texto' => $motivo->getLabel(),
            ], MotivoAvaliacao::cases()),
        ]);
    }

    /**
     * Avaliar uma resposta
     *
     * Grava se a resposta foi útil. Quando não foi, o `motivo` e o `comentario` podem vir
     * logo neste pedido ou depois: a resposta traz em `completar_url` o endereço para os
     * enviar com PATCH durante a hora seguinte. Assim o "Não" conta mesmo que a pessoa não
     * queira explicar.
     *
     * @throws ModelNotFoundException se a pergunta não existir ou não estiver publicada.
     */
    #[PathParameter('pergunta', description: 'Slug da pergunta.', example: 'como-renovo-um-emprestimo')]
    #[QueryParameter('lang', description: 'Língua das mensagens: `pt` (por omissão) ou `en`.', type: 'string', example: 'en')]
    public function store(AvaliarRequest $request, string $pergunta): JsonResponse
    {
        $pergunta = Pergunta::publicadas()->where('slug', $pergunta)->firstOrFail();
        $avaliacao = $pergunta->avaliacoes()->create($request->validated());

        return (new AvaliacaoResource($avaliacao))->response()->setStatusCode(201);
    }

    /**
     * Completar uma avaliação
     *
     * Junta o motivo, a sugestão ou ambos a uma avaliação com `util: false`. Usa-se o
     * endereço recebido em `completar_url` tal como veio, porque está assinado: alterado,
     * ou passada uma hora, dá 403.
     */
    #[PathParameter('avaliacao', description: 'Vem já preenchido em `completar_url`.')]
    #[QueryParameter('expires', description: 'Vem já preenchido em `completar_url`.', required: true, type: 'integer')]
    #[QueryParameter('signature', description: 'Vem já preenchido em `completar_url`.', required: true, type: 'string')]
    public function update(CompletarAvaliacaoRequest $request, Avaliacao $avaliacao): AvaliacaoResource
    {
        $avaliacao->update($request->validated());

        return new AvaliacaoResource($avaliacao);
    }
}
