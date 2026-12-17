<?php

namespace App\Services;

use App\Models\Pergunta;
use App\Models\Servico;
use App\Models\Tema;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importa perguntas e respostas de um ficheiro CSV.
 *
 * Faz-se em dois passos: analisar() diz o que vai acontecer a cada linha, sem gravar nada
 * (é o que o ecrã mostra antes de avançar), e importar() grava as linhas sem problemas.
 *
 * O CSV só precisa da pergunta, da resposta e do tema: o serviço e a categoria vêm do tema.
 * A coluna do serviço só faz falta quando dois serviços têm temas com o mesmo nome.
 */
class ImportarPerguntas
{
    /** Pergunta que ainda não existe: é criada como rascunho. */
    public const NOVA = 'nova';

    /** Pergunta que já existe: só passa a aparecer também no tema. */
    public const LIGAR = 'ligar';

    /** Pergunta que já está no tema: não há nada a fazer. */
    public const REPETIDA = 'repetida';

    /** Falta alguma coisa: a linha não é importada. */
    public const ERRO = 'erro';

    public const MAXIMO_LINHAS = 1000;

    /**
     * Palavras que identificam cada coluna pelo título (sem acentos nem maiúsculas).
     */
    private const TITULOS = [
        'pergunta' => ['pergunta', 'perguntas', 'questao', 'questoes', 'duvida', 'duvidas', 'question'],
        'resposta' => ['resposta', 'respostas', 'answer'],
        'tema' => ['tema', 'temas', 'topico', 'topicos', 'assunto', 'assuntos', 'topic'],
        'servico' => ['servico', 'servicos', 'service'],
    ];

    /**
     * Colunas que têm de existir, como aparecem nas mensagens.
     */
    private const OBRIGATORIAS = [
        'pergunta' => 'a pergunta',
        'resposta' => 'a resposta',
        'tema' => 'o tema',
    ];

    public function __construct(private LeitorCsv $leitor) {}

    /**
     * Diz o que vai acontecer a cada linha, sem gravar nada.
     *
     * @return array{
     *     erro: ?string,
     *     colunas: array<string, string>,
     *     ignoradas: list<string>,
     *     linhas: list<array{numero: int, pergunta: string, resposta: string, tema: ?Tema, tema_texto: string, existente: ?Pergunta, estado: string, mensagem: string}>
     * }
     */
    public function analisar(string $conteudo, User $user): array
    {
        $resultado = ['erro' => null, 'colunas' => [], 'ignoradas' => [], 'linhas' => []];

        // Um .xlsx é um ficheiro zip, que começa sempre por "PK".
        if (str_starts_with($conteudo, "PK\x03\x04")) {
            return ['erro' => 'Este ficheiro é do Excel, não é um CSV. No Excel, use «Guardar como» e escolha «CSV UTF-8».'] + $resultado;
        }

        $linhas = $this->leitor->ler($conteudo);

        if ($linhas === []) {
            return ['erro' => 'O ficheiro está vazio.'] + $resultado;
        }

        $temas = $this->porNome(Tema::query()->with('servico')->withCount('categorias')->get());
        $servicos = $this->porNome(Servico::all());

        $titulos = $this->titulos(reset($linhas));
        $cabecalho = $titulos === [] ? null : reset($linhas);
        // O true mantém os números das linhas, que são os da folha de cálculo.
        $linhas = $cabecalho === null ? $linhas : array_slice($linhas, 1, null, true);

        if ($linhas === []) {
            return ['erro' => 'O ficheiro só tem os títulos das colunas. Acrescente pelo menos uma pergunta.'] + $resultado;
        }

        if (count($linhas) > self::MAXIMO_LINHAS) {
            return ['erro' => 'O ficheiro tem '.count($linhas).' perguntas e o máximo por importação é '.self::MAXIMO_LINHAS.'. Divida-o em ficheiros mais pequenos.'] + $resultado;
        }

        $largura = $cabecalho === null ? $this->leitor->numeroDeColunas($linhas) : count($cabecalho);
        $colunas = $this->detetarColunas($titulos, $linhas, $largura, $temas, $servicos);

        $nomeDaColuna = fn (int $indice): string => filled($cabecalho[$indice] ?? null) ? "«{$cabecalho[$indice]}»" : 'coluna '.($indice + 1);
        $resultado['colunas'] = array_map($nomeDaColuna, $colunas);
        $resultado['ignoradas'] = collect($largura > 0 ? range(0, $largura - 1) : [])
            ->diff($colunas)
            ->filter(fn (int $indice): bool => filled($cabecalho[$indice] ?? null) || $this->valores($linhas, $indice) !== [])
            ->map($nomeDaColuna)
            ->values()
            ->all();

        if ($emFalta = array_diff_key(self::OBRIGATORIAS, $colunas)) {
            return ['erro' => 'Não foi possível perceber em que coluna está '.collect($emFalta)->join(', ', ' e ')
                .'. Confirme que a coluna existe e escreva na primeira linha do ficheiro os títulos: Pergunta, Resposta e Tema.'] + $resultado;
        }

        $resultado['linhas'] = $this->analisarLinhas($linhas, $colunas, $largura, $temas, $servicos, $user);

        return $resultado;
    }

    /**
     * Grava as linhas sem problemas. Volta a analisar o ficheiro, porque entre ver o resultado
     * e carregar no botão o FAQ pode ter mudado.
     *
     * @return array{criadas: int, ligadas: int, por_importar: list<int>, erro: ?string}
     */
    public function importar(string $conteudo, User $user): array
    {
        $analise = $this->analisar($conteudo, $user);
        $linhas = collect($analise['linhas']);

        // Ou fica tudo gravado, ou nada.
        DB::transaction(function () use ($linhas): void {
            /** @var array<string, Pergunta> $criadas */
            $criadas = [];

            foreach ($linhas as $linha) {
                $chave = $this->chave($linha['pergunta']);

                if ($linha['estado'] === self::NOVA) {
                    $criadas[$chave] = Pergunta::create([
                        'servico_id' => $linha['tema']->servico_id,
                        'pergunta' => $linha['pergunta'],
                        'slug' => Pergunta::slugLivre(Str::limit(Str::slug($linha['pergunta']), 200, '') ?: 'pergunta'),
                        'resposta' => $linha['resposta'],
                        'publicada' => false,
                    ]);
                    $criadas[$chave]->temas()->attach($linha['tema']);
                }

                if ($linha['estado'] === self::LIGAR) {
                    $pergunta = $linha['existente'] ?? $criadas[$chave];
                    $pergunta->temas()->syncWithoutDetaching($linha['tema']);

                    // Como em CreatePergunta: sem responsável, passa a ser de quem a usa.
                    if ($pergunta->servico_id === null && $linha['tema']->servico_id !== null) {
                        $pergunta->update(['servico_id' => $linha['tema']->servico_id]);
                    }
                }
            }
        });

        return [
            'criadas' => $linhas->where('estado', self::NOVA)->count(),
            'ligadas' => $linhas->where('estado', self::LIGAR)->count(),
            'por_importar' => $linhas->where('estado', self::ERRO)->pluck('numero')->all(),
            'erro' => $analise['erro'],
        ];
    }

    /**
     * @param  array<int, list<string>>  $linhas
     * @param  array<string, int>  $colunas
     * @param  array<string, list<Tema>>  $temas
     * @param  array<string, list<Servico>>  $servicos
     * @return list<array<string, mixed>>
     */
    private function analisarLinhas(array $linhas, array $colunas, int $largura, array $temas, array $servicos, User $user): array
    {
        $existentes = Pergunta::query()->with('temas:id')->orderBy('id')->get()
            ->groupBy(fn (Pergunta $pergunta): string => $this->chave($pergunta->pergunta));

        $analisadas = [];
        // Linha do ficheiro onde cada pergunta nova aparece primeiro, e as ligações já previstas.
        $novas = [];
        $ligacoes = [];

        foreach ($linhas as $numero => $celulas) {
            $valor = fn (string $coluna): string => isset($colunas[$coluna]) ? ($celulas[$colunas[$coluna]] ?? '') : '';

            $pergunta = Str::squish($valor('pergunta'));
            $resposta = $this->respostaEmHtml($valor('resposta'));
            $chave = $this->chave($pergunta);
            [$tema, $erroDoTema] = $this->encontrarTema($valor('tema'), $valor('servico'), $temas, $servicos, $user);

            $existente = $tema ? $this->escolherExistente($existentes->get($chave), $tema) : $existentes->get($chave)?->first();
            $jaVista = $novas[$chave] ?? null;

            $erros = array_filter([
                array_filter(array_slice($celulas, $largura), filled(...)) !== []
                    ? 'Tem mais colunas do que devia. Se a resposta tiver o separador do ficheiro («;» ou «,»), ponha-a entre aspas.' : null,
                $pergunta === '' ? 'Falta a pergunta.' : null,
                mb_strlen($pergunta) > 255 ? 'A pergunta tem mais de 255 caracteres.' : null,
                // Numa pergunta que já existe não se usa a resposta do ficheiro, por isso pode faltar.
                $resposta === '' && $pergunta !== '' && ! $existente && ! $jaVista ? 'Falta a resposta.' : null,
                $erroDoTema,
            ]);

            $linha = [
                'numero' => $numero,
                'pergunta' => $pergunta,
                'resposta' => $resposta,
                'tema' => $tema,
                'tema_texto' => $valor('tema'),
                'existente' => $existente,
            ];

            if ($erros !== []) {
                $analisadas[] = [...$linha, 'estado' => self::ERRO, 'mensagem' => implode(' ', $erros)];

                continue;
            }

            $ligacao = "{$tema->id}|{$chave}";
            $repetida = isset($ligacoes[$ligacao]) || $existente?->temas->contains($tema);
            $ligacoes[$ligacao] = true;

            [$estado, $mensagem] = match (true) {
                $repetida => [self::REPETIDA, $existente?->temas->contains($tema)
                    ? 'Já está neste tema. A resposta atual não muda.'
                    : 'Está repetida no ficheiro. Só conta a primeira vez.'],
                $existente !== null => [self::LIGAR, 'Já existe no FAQ: passa a aparecer também neste tema. A resposta atual não muda.'],
                $jaVista !== null => [self::LIGAR, "É a mesma pergunta da linha {$jaVista}: fica uma só, nos dois temas, com a resposta dessa linha."],
                default => [self::NOVA, 'Pergunta nova, fica como rascunho.'],
            };

            if ($estado === self::NOVA) {
                $novas[$chave] = $numero;
            }

            if ($estado !== self::REPETIDA && (! $tema->ativo || $tema->categorias_count === 0)) {
                $mensagem .= $tema->ativo
                    ? ' Atenção: o tema não está em nenhuma categoria, por isso não aparece no site.'
                    : ' Atenção: o tema está inativo, por isso não aparece no site.';
            }

            $analisadas[] = [...$linha, 'estado' => $estado, 'mensagem' => $mensagem];
        }

        return $analisadas;
    }

    /**
     * Tema a que a linha pertence, ou a explicação de porque não se sabe qual é.
     *
     * @param  array<string, list<Tema>>  $temas
     * @param  array<string, list<Servico>>  $servicos
     * @return array{?Tema, ?string}
     */
    private function encontrarTema(string $texto, string $textoServico, array $temas, array $servicos, User $user): array
    {
        if ($texto === '') {
            return [null, 'Falta o tema.'];
        }

        /** @var Collection<int, Tema> $encontrados */
        $encontrados = collect($temas[$this->chave($texto)] ?? []);

        if ($encontrados->isEmpty()) {
            return [null, "O tema «{$texto}» não existe. Corrija o nome ou crie o tema primeiro."];
        }

        if ($textoServico !== '') {
            $servico = $servicos[$this->chave($textoServico)][0] ?? null;

            if ($servico === null) {
                return [null, "O serviço «{$textoServico}» não existe."];
            }

            $encontrados = $encontrados->where('servico_id', $servico->id);

            if ($encontrados->isEmpty()) {
                return [null, "O serviço «{$servico->nome}» não tem o tema «{$texto}»."];
            }
        }

        $nomes = fn (Collection $temas): string => $temas->map(fn (Tema $tema): string => $tema->servico?->nome ?? 'sem serviço')->unique()->join(', ', ' e ');
        $geridos = $encontrados->filter(fn (Tema $tema): bool => $user->podeGerirServico($tema->servico_id));

        if ($geridos->isEmpty()) {
            return [null, "O tema «{$texto}» é de um serviço que não gere ({$nomes($encontrados)})."];
        }

        if ($geridos->count() === 1) {
            return [$geridos->first(), null];
        }

        return [null, $geridos->unique('servico_id')->count() === 1
            ? "O serviço «{$geridos->first()->servico?->nome}» tem mais do que um tema «{$texto}». Mude o nome de um deles."
            : "O tema «{$texto}» existe em vários serviços ({$nomes($geridos)}). Escreva na coluna «Serviço» do ficheiro o nome de um deles."];
    }

    /**
     * Temas ou serviços pelo nome e pelo slug, para os encontrar sem percorrer a lista em cada linha.
     *
     * @template T of Tema|Servico
     *
     * @param  Collection<int, T>  $registos
     * @return array<string, list<T>>
     */
    private function porNome(Collection $registos): array
    {
        $porNome = [];

        foreach ($registos as $registo) {
            foreach (array_unique([$this->chave($registo->nome), $this->chave($registo->slug)]) as $chave) {
                $porNome[$chave][] = $registo;
            }
        }

        return $porNome;
    }

    /**
     * Pode haver mais do que uma pergunta com o mesmo texto (as versões próprias). Prefere a que
     * já está no tema, depois a do serviço do tema e, por fim, a original.
     *
     * @param  ?Collection<int, Pergunta>  $perguntas
     */
    private function escolherExistente(?Collection $perguntas, Tema $tema): ?Pergunta
    {
        return $perguntas?->sortBy(fn (Pergunta $pergunta): int => match (true) {
            $pergunta->temas->contains($tema) => 0,
            $pergunta->servico_id === $tema->servico_id => 1,
            $pergunta->origem_id === null => 2,
            default => 3,
        })->first();
    }

    /**
     * Índice de cada coluna que tem um título conhecido, ou nada se a primeira linha já for uma pergunta.
     *
     * @param  list<string>  $linha
     * @return array<string, int>
     */
    private function titulos(array $linha): array
    {
        // Um título é curto e não é uma pergunta ("Qual é o serviço...?").
        $titulos = array_filter(
            array_map($this->chave(...), $linha),
            fn (string $titulo): bool => $titulo !== '' && substr_count($titulo, ' ') < 4,
        );

        if (str_contains(implode('', $linha), '?')) {
            return [];
        }

        $colunas = [];

        // Primeiro os títulos exatos ("Tema"), que são mais certos do que os outros ("Texto da pergunta").
        foreach (self::TITULOS as $coluna => $palavras) {
            foreach ($titulos as $indice => $titulo) {
                if (! isset($colunas[$coluna]) && in_array($titulo, $palavras, true)) {
                    $colunas[$coluna] = $indice;
                }
            }
        }

        $exatos = count($colunas);

        // Nos outros conta a primeira palavra conhecida: "Tema da pergunta" é o tema.
        foreach ($titulos as $indice => $titulo) {
            foreach (in_array($indice, $colunas, true) ? [] : explode(' ', $titulo) as $palavra) {
                $coluna = collect(self::TITULOS)->search(fn (array $palavras): bool => in_array($palavra, $palavras, true)) ?: null;

                if ($coluna !== null) {
                    $colunas[$coluna] ??= $indice;

                    break;
                }
            }
        }

        // Uma só palavra conhecida no meio de um texto não chega para dizer que a linha é de títulos.
        return $exatos > 0 || count($colunas) > 1 ? $colunas : [];
    }

    /**
     * Completa as colunas que os títulos não disseram, a partir do que está escrito nelas.
     *
     * @param  array<string, int>  $colunas
     * @param  array<int, list<string>>  $linhas
     * @param  array<string, list<Tema>>  $temas
     * @param  array<string, list<Servico>>  $servicos
     * @return array<string, int>
     */
    private function detetarColunas(array $colunas, array $linhas, int $largura, array $temas, array $servicos): array
    {
        if ($largura === 0) {
            return $colunas;
        }

        $livres = fn (): array => array_filter(
            array_diff(range(0, $largura - 1), $colunas),
            fn (int $indice): bool => $this->valores($linhas, $indice) !== [],
        );

        // De 0 a 1: a parte dos valores da coluna que passa no teste.
        $parte = function (int $indice, callable $teste) use ($linhas): float {
            $valores = $this->valores($linhas, $indice);

            return count(array_filter($valores, $teste)) / count($valores);
        };

        $eTema = fn (string $valor): bool => isset($temas[$this->chave($valor)]);
        $eServico = fn (string $valor): bool => isset($servicos[$this->chave($valor)]);

        // O serviço é opcional, por isso só conta se a maior parte dos valores forem serviços.
        if (! isset($colunas['servico'])) {
            $indice = collect($livres())->sortByDesc(fn (int $i): float => $parte($i, $eServico))->first();

            if ($indice !== null && $parte($indice, $eServico) > max(0.5, $parte($indice, $eTema))) {
                $colunas['servico'] = $indice;
            }
        }

        // Tema: nomes de temas que existem.
        if (! isset($colunas['tema'])) {
            $indice = collect($livres())->sortByDesc(fn (int $i): float => $parte($i, $eTema))->first();

            if ($indice !== null && $parte($indice, $eTema) > 0) {
                $colunas['tema'] = $indice;
            }
        }

        // Pergunta: textos que acabam em "?".
        if (! isset($colunas['pergunta'])) {
            $acabaEmInterrogacao = fn (string $valor): bool => str_ends_with($valor, '?');
            $indice = collect($livres())->sortByDesc(fn (int $i): float => $parte($i, $acabaEmInterrogacao))->first();

            if ($indice !== null && $parte($indice, $acabaEmInterrogacao) > 0.5) {
                $colunas['pergunta'] = $indice;
            }
        }

        // Resposta: o texto mais comprido do que sobra.
        if (! isset($colunas['resposta']) && isset($colunas['pergunta'])) {
            $indice = collect($livres())
                ->sortByDesc(fn (int $i): float => collect($this->valores($linhas, $i))->avg(mb_strlen(...)))
                ->first();

            if ($indice !== null) {
                $colunas['resposta'] = $indice;
            }
        }

        // Se só sobra uma coluna, é a do tema, mesmo que nenhum dos nomes exista ainda.
        if (! isset($colunas['tema']) && isset($colunas['pergunta']) && count($livres()) === 1) {
            $colunas['tema'] = collect($livres())->first();
        }

        return $colunas;
    }

    /**
     * Valores preenchidos de uma coluna.
     *
     * @param  array<int, list<string>>  $linhas
     * @return list<string>
     */
    private function valores(array $linhas, int $indice): array
    {
        return array_values(array_filter(array_column($linhas, $indice), filled(...)));
    }

    /**
     * Texto simplificado para comparar: sem acentos, maiúsculas, pontuação nem espaços a mais.
     */
    private function chave(string $texto): string
    {
        // O "+" e o "#" contam: C, C++ e C# são coisas diferentes.
        $chave = trim(preg_replace('/[^a-z0-9+#]+/', ' ', Str::lower(Str::ascii($texto))));

        return $chave === '' ? $texto : $chave;
    }

    /**
     * Numa célula a resposta costuma ser texto simples: passa a parágrafos e mudanças de linha.
     * Se já vier em HTML (por exemplo, de outro sistema), fica só o que é seguro.
     */
    private function respostaEmHtml(string $texto): string
    {
        $temHtml = preg_match('~</?(p|br|div|ul|ol|li|strong|b|em|i|a|h2|h3)\b[^>]*>~i', $texto) === 1;

        $html = $temHtml
            ? Str::sanitizeHtml($texto)
            : collect(preg_split('/\R\s*\R/u', $texto, -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn (string $paragrafo): string => '<p>'.preg_replace('/\R/u', '<br>', e(trim($paragrafo))).'</p>')
                ->implode('');

        return Pergunta::textoSemHtml($html) === '' ? '' : $html;
    }
}
