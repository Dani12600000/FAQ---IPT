<?php

namespace App\Http\Resources;

use App\Models\Pergunta;
use App\Models\RespostaPorTipo;
use App\Support\Idioma;
use Dedoc\Scramble\Attributes\SchemaName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin Pergunta
 */
#[SchemaName('Pergunta')]
class PerguntaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // VERSÃO 0: respostas por tipo de pessoa desativadas a pedido do Dr. Joaquim Pombo.
        // A API ignora ?tipo_pessoa= e devolve sempre a resposta geral. Para reativar,
        // descomentar os blocos marcados com «VERSÃO 0» e apagar a linha «$tipo = null».
        //
        // // O tipo vem do mapa já carregado, para não fazer uma consulta por pergunta.
        // // Sem tipo indicado (ou sem resposta para ele), fica a resposta geral, que é
        // // a usada por quem não escolhe nada: o visitante.
        // $slug = $request->query('tipo_pessoa');
        // $ativas = $this->relationLoaded('respostasPorTipo') ? $this->respostasAtivas() : collect();
        // $tipo = filled($slug)
        //     ? $ativas->first(fn (RespostaPorTipo $resposta): bool => $resposta->tipo->slug === $slug)?->tipo
        //     : null;
        $tipo = null;

        return [
            'slug' => $this->slug,
            'pergunta' => $this->traduzir('pergunta'),
            'resposta' => $this->respostaSegura($tipo),
            'resposta_texto' => $this->respostaTexto($tipo),
            // Língua em que a resposta está: a pedida (?lang=) ou "pt" quando ainda não há tradução.
            'idioma' => $this->idiomaDaResposta($tipo),
            // VERSÃO 0: mapa respostas_por_tipo desativado.
            // // Respostas específicas, indexadas pelo slug do tipo de pessoa.
            // 'respostas_por_tipo' => $this->whenLoaded('respostasPorTipo', fn () => $this->respostasAtivas()
            //     ->mapWithKeys(fn (RespostaPorTipo $resposta): array => [$resposta->tipo->slug => [
            //         'resposta' => $resposta->respostaSegura(),
            //         'resposta_texto' => $resposta->resposta_texto,
            //     ]])
            //     ->all()),
            'url' => route('faq.canonica', [$this->slug, ...Idioma::parametros()]),
            // Data da última alteração do texto da pergunta ou da resposta (ISO 8601).
            'atualizado_em' => $this->ultimaVersao?->created_at->toIso8601String(),
            // Posição dentro do tema (só quando a pergunta vem de um tema).
            'ordem' => $this->whenPivotLoaded('tema_pergunta', fn (): int => $this->pivot->ordem),
            // Onde a pergunta aparece no site (só no detalhe da pergunta).
            'caminhos' => $this->when($request->routeIs('api.perguntas.show'), fn () => $this->caminhos()->map(fn (array $c) => [
                'servico' => ['slug' => $c['servico']->slug, 'nome' => $c['servico']->traduzir('nome')],
                'categoria' => ['slug' => $c['categoria']->slug, 'nome' => $c['categoria']->traduzir('nome')],
                'tema' => ['slug' => $c['tema']->slug, 'nome' => $c['tema']->traduzir('nome')],
                'url' => route('faq.pergunta', [$c['servico']->slug, $c['categoria']->slug, $c['tema']->slug, $this->slug, ...Idioma::parametros()]),
            ])),
        ];
    }

    /**
     * Tipos desativados não são conteúdo ativo: não aparecem no mapa nem podem ser
     * pedidos com ?tipo_pessoa=.
     *
     * @return Collection<int, RespostaPorTipo>
     */
    private function respostasAtivas(): Collection
    {
        return $this->respostasPorTipo->filter(fn (RespostaPorTipo $resposta): bool => (bool) $resposta->tipo?->ativo);
    }
}
