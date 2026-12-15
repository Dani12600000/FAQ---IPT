<?php

namespace App\Models;

use App\Enums\MotivoAvaliacao;
use App\Support\Idioma;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * Uma resposta a "Esta resposta foi útil?". Quem responde "Não" pode a seguir dizer o
 * motivo e deixar uma sugestão. É sempre anónima: não se guarda quem respondeu.
 */
// O Laravel pluraliza em inglês ("avaliacaos"), por isso o nome da tabela é indicado aqui.
#[Table('avaliacoes')]
#[Fillable(['pergunta_id', 'util', 'motivo', 'comentario', 'tratada_em'])]
class Avaliacao extends Model
{
    /**
     * A tabela só tem created_at.
     */
    public const UPDATED_AT = null;

    /**
     * Tamanho máximo da sugestão (o mesmo da coluna na base de dados).
     */
    public const MAXIMO_COMENTARIO = 500;

    /**
     * @return BelongsTo<Pergunta, $this>
     */
    public function pergunta(): BelongsTo
    {
        return $this->belongsTo(Pergunta::class);
    }

    /**
     * Endereço para juntar o motivo e a sugestão a esta avaliação, ou null se foi útil.
     *
     * É um "URL assinado" do Laravel: leva uma assinatura que só o servidor sabe fazer e
     * deixa de servir ao fim de uma hora. Assim só quem acabou de responder a pode
     * completar, sem contas nem cookies. A assinatura não inclui o domínio
     * (absolute: false), para funcionar também atrás de um proxy.
     */
    public function urlParaCompletar(string $rota): ?string
    {
        if ($this->util) {
            return null;
        }

        return url(URL::temporarySignedRoute(
            $rota,
            now()->addHour(),
            ['avaliacao' => $this->id, ...Idioma::parametros()],
            absolute: false,
        ));
    }

    /**
     * Avaliações com motivo ou sugestão que a equipa ainda não deu por tratadas.
     */
    #[Scope]
    protected function comSugestaoPorTratar(Builder $query): void
    {
        $query
            ->whereNull('tratada_em')
            ->where(fn (Builder $q) => $q->whereNotNull('motivo')->orWhereNotNull('comentario'));
    }

    /**
     * Apaga o texto das sugestões antigas, que pode ter dados pessoais (ver
     * routes/console.php). O sim/não e o motivo ficam, para as estatísticas.
     */
    public static function apagarComentariosAntigos(): int
    {
        return static::query()
            ->whereNotNull('comentario')
            ->where('created_at', '<', now()->subMonths(config('faq.comentarios_meses_a_guardar')))
            ->update(['comentario' => null]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'util' => 'boolean',
            'motivo' => MotivoAvaliacao::class,
            'tratada_em' => 'datetime',
        ];
    }
}
