<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvaliarRequest;
use App\Http\Requests\CompletarAvaliacaoRequest;
use App\Models\Avaliacao;
use App\Models\Pergunta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Esta resposta foi útil?" no site, em dois passos: primeiro sim/não e, a quem responde
 * "Não", o que se pode melhorar. O primeiro passo fica logo gravado, por isso quem não
 * quiser explicar o "Não" conta na mesma.
 *
 * Não há contas nem cookies de rastreio; os abusos são travados por IP (throttle na rota).
 */
class AvaliacaoController extends Controller
{
    public function store(AvaliarRequest $request, string $pergunta): JsonResponse|RedirectResponse
    {
        $pergunta = Pergunta::publicadas()->where('slug', $pergunta)->firstOrFail();
        $avaliacao = $pergunta->avaliacoes()->create($request->validated());

        return $this->responder(
            $request,
            $avaliacao,
            self::agradecimento($avaliacao->util),
            $avaliacao->urlParaCompletar('faq.avaliacao.completar'),
            201,
        );
    }

    /**
     * Só se chega aqui com o URL assinado recebido ao responder "Não" (ver a rota).
     */
    public function update(CompletarAvaliacaoRequest $request, Avaliacao $avaliacao): JsonResponse|RedirectResponse
    {
        $avaliacao->update($request->validated());

        return $this->responder($request, $avaliacao, self::agradecimentoDaSugestao());
    }

    public static function agradecimento(bool $util): string
    {
        return $util
            ? __('Obrigado pela sua opinião.')
            : __('Obrigado. A sua opinião ajuda-nos a melhorar esta resposta.');
    }

    public static function agradecimentoDaSugestao(): string
    {
        return __('Sugestão recebida, obrigado! É com ideias destas que as respostas melhoram.');
    }

    /**
     * Com JavaScript responde em JSON; sem JavaScript volta à página, que mostra o passo
     * seguinte a partir do que fica na sessão só até ao próximo pedido (ver x-avaliacao).
     */
    private function responder(Request $request, Avaliacao $avaliacao, string $mensagem, ?string $completarUrl = null, int $estado = 200): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['mensagem' => $mensagem, 'completar_url' => $completarUrl], $estado);
        }

        return back()->with('avaliacao', [
            'pergunta' => $avaliacao->pergunta_id,
            'util' => $avaliacao->util,
            'mensagem' => $mensagem,
            'completar_url' => $completarUrl,
        ]);
    }
}
