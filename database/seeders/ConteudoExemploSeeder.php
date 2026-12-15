<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Pergunta;
use App\Models\Servico;
use App\Models\Tema;
// use App\Models\TipoPessoa; // VERSÃO 0
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Conteúdo de exemplo para demonstrar o FAQ.
 *
 * Não é informação oficial do IPT: todas as respostas começam por
 * "Resposta de exemplo:" e não indicam prazos, valores nem regras reais.
 *
 * Pode correr-se várias vezes: os registos são encontrados pelo slug (e serviço) e
 * atualizados, e as ligações são acertadas (incluindo a ordem).
 */
class ConteudoExemploSeeder extends Seeder
{
    /**
     * Tipos de pessoas disponíveis no seletor do site.
     *
     * @var array<string, array{nome: string, ordem: int}>
     */
    private const TIPOS_PESSOA = [
        'aluno' => ['nome' => 'Aluno', 'ordem' => 1],
        'docente' => ['nome' => 'Docente', 'ordem' => 2],
        'funcionario' => ['nome' => 'Funcionário', 'ordem' => 3],
    ];

    /**
     * Traduções em inglês de parte do conteúdo. O resto fica de propósito só em português,
     * para se ver no site em inglês o aviso de resposta ainda não traduzida.
     *
     * @var array<string, array<string, array<string, string>>>
     */
    private const INGLES = [
        'tipos' => [
            'aluno' => ['nome_en' => 'Student'],
            'docente' => ['nome_en' => 'Lecturer'],
            'funcionario' => ['nome_en' => 'Staff'],
        ],
        'servicos' => [
            'servicos-academicos' => ['nome_en' => 'Academic Services', 'descricao_en' => 'Enrolment, registration, tuition fees and documents.'],
            'acao-social' => ['nome_en' => 'Social Services', 'descricao_en' => 'Grants, accommodation and meals.'],
            'biblioteca' => ['nome_en' => 'Library', 'descricao_en' => 'Loans and digital resources.'],
            'internacional' => ['nome_en' => 'International Office', 'descricao_en' => 'Mobility and international students.'],
        ],
        'categorias' => [
            'emprestimos' => ['nome_en' => 'Loans'],
            'recursos-digitais' => ['nome_en' => 'Digital resources'],
            'mobilidade-erasmus' => ['nome_en' => 'Erasmus+ mobility'],
            'alojamento' => ['nome_en' => 'Accommodation'],
        ],
        'temas' => [
            'requisicao-e-renovacao' => ['nome_en' => 'Borrowing and renewals'],
            'acesso-remoto' => ['nome_en' => 'Remote access'],
            'preparar-a-partida' => ['nome_en' => 'Getting ready to leave'],
            'residencias' => ['nome_en' => 'Residences'],
        ],
        'perguntas' => [
            'quantos-livros-posso-requisitar' => [
                'pergunta_en' => 'How many books can I borrow?',
                'resposta_en' => '<p><strong>Example answer:</strong> the number of items and the loan period for each type of user will go here.</p>',
            ],
            'como-renovo-um-emprestimo' => [
                'pergunta_en' => 'How do I renew a loan?',
                'resposta_en' => '<p><strong>Example answer:</strong> how to renew a loan, in person or online, will be explained here.</p>',
            ],
            'como-me-candidato-a-uma-residencia' => [
                'pergunta_en' => 'How do I apply for a place in a residence?',
                'resposta_en' => '<p><strong>Example answer:</strong> the application process for the residences will go here. This question appears in Social Services and in the International Office.</p>',
            ],
            'que-documentos-preciso-antes-de-partir-em-erasmus' => [
                'pergunta_en' => 'Which documents do I need before leaving on Erasmus+?',
                'resposta_en' => '<p><strong>Example answer:</strong> the list of documents to prepare before the mobility, such as the learning agreement, will go here.</p>',
            ],
            // Só a pergunta está traduzida: a resposta aparece em português, com aviso.
            'como-sao-reconhecidas-as-unidades-curriculares-feitas-em-erasmus' => [
                'pergunta_en' => 'How are course units taken during Erasmus+ recognised?',
            ],
        ],
    ];

    /**
     * Serviços, pela ordem da página inicial, com as suas categorias por ordem.
     *
     * @var array<string, array{nome: string, descricao: string, categorias: list<string>}>
     */
    private const SERVICOS = [
        'servicos-academicos' => [
            'nome' => 'Serviços Académicos',
            'descricao' => 'Matrículas, inscrições, propinas e documentos.',
            'categorias' => ['candidaturas-e-matriculas', 'propinas-e-pagamentos', 'certidoes-e-documentos'],
        ],
        'acao-social' => [
            'nome' => 'Ação Social',
            'descricao' => 'Bolsas, alojamento e alimentação.',
            'categorias' => ['bolsas-de-estudo', 'alojamento', 'alimentacao', 'propinas-e-pagamentos'],
        ],
        'biblioteca' => [
            'nome' => 'Biblioteca',
            'descricao' => 'Empréstimos e recursos digitais.',
            'categorias' => ['emprestimos', 'recursos-digitais'],
        ],
        'internacional' => [
            'nome' => 'Internacional',
            'descricao' => 'Mobilidade e estudantes internacionais.',
            'categorias' => ['mobilidade-erasmus', 'candidaturas-e-matriculas', 'alojamento', 'bolsas-de-estudo', 'certidoes-e-documentos'],
        ],
    ];

    /**
     * Categorias com os seus temas por ordem. Cada serviço que as usa fica com as suas.
     *
     * @var array<string, array{nome: string, temas: list<string>}>
     */
    private const CATEGORIAS = [
        'candidaturas-e-matriculas' => [
            'nome' => 'Candidaturas e matrículas',
            'temas' => ['primeira-matricula', 'inscricao-em-unidades-curriculares', 'estudantes-internacionais'],
        ],
        'propinas-e-pagamentos' => [
            'nome' => 'Propinas e pagamentos',
            'temas' => ['pagamento-de-propinas', 'isencoes-e-reducoes'],
        ],
        'certidoes-e-documentos' => [
            'nome' => 'Certidões e documentos',
            'temas' => ['pedido-de-certidoes'],
        ],
        'bolsas-de-estudo' => [
            'nome' => 'Bolsas de estudo',
            'temas' => ['candidatura-a-bolsa', 'isencoes-e-reducoes'],
        ],
        'alojamento' => [
            'nome' => 'Alojamento',
            'temas' => ['residencias'],
        ],
        'alimentacao' => [
            'nome' => 'Alimentação',
            'temas' => ['cantinas-e-bares'],
        ],
        'emprestimos' => [
            'nome' => 'Empréstimos',
            'temas' => ['requisicao-e-renovacao'],
        ],
        'recursos-digitais' => [
            'nome' => 'Recursos digitais',
            'temas' => ['acesso-remoto'],
        ],
        'mobilidade-erasmus' => [
            'nome' => 'Mobilidade Erasmus+',
            'temas' => ['preparar-a-partida', 'estudantes-internacionais'],
        ],
    ];

    /**
     * Temas com as suas perguntas por ordem.
     *
     * @var array<string, array{nome: string, perguntas: list<string>}>
     */
    private const TEMAS = [
        'primeira-matricula' => [
            'nome' => 'Primeira matrícula',
            'perguntas' => ['como-faco-a-primeira-matricula', 'que-documentos-preciso-para-me-matricular'],
        ],
        'inscricao-em-unidades-curriculares' => [
            'nome' => 'Inscrição em unidades curriculares',
            'perguntas' => ['como-me-inscrevo-nas-unidades-curriculares', 'posso-alterar-a-inscricao-depois-de-a-submeter', 'como-sao-reconhecidas-as-unidades-curriculares-feitas-em-erasmus'],
        ],
        'estudantes-internacionais' => [
            'nome' => 'Estudantes internacionais',
            'perguntas' => ['como-peco-o-reconhecimento-de-estudos-feitos-no-estrangeiro', 'que-documentos-preciso-para-me-matricular', 'como-peco-uma-certidao-de-matricula'],
        ],
        'pagamento-de-propinas' => [
            'nome' => 'Pagamento de propinas',
            'perguntas' => ['quais-sao-as-formas-de-pagamento-das-propinas', 'posso-pagar-as-propinas-em-prestacoes', 'o-que-acontece-se-pagar-uma-propina-fora-do-prazo', 'a-bolsa-de-estudo-cobre-a-propina'],
        ],
        'isencoes-e-reducoes' => [
            'nome' => 'Isenções e reduções',
            'perguntas' => ['quem-pode-pedir-isencao-ou-reducao-de-propinas', 'como-me-candidato-a-uma-bolsa-de-estudo', 'posso-pagar-as-propinas-em-prestacoes'],
        ],
        'pedido-de-certidoes' => [
            'nome' => 'Pedido de certidões',
            'perguntas' => ['como-peco-uma-certidao-de-matricula', 'quanto-tempo-demora-a-emissao-de-uma-certidao'],
        ],
        'candidatura-a-bolsa' => [
            'nome' => 'Candidatura a bolsa',
            'perguntas' => ['como-me-candidato-a-uma-bolsa-de-estudo', 'a-bolsa-de-estudo-cobre-a-propina'],
        ],
        'residencias' => [
            'nome' => 'Residências',
            'perguntas' => ['como-me-candidato-a-uma-residencia', 'posso-ficar-na-residencia-durante-as-ferias'],
        ],
        'cantinas-e-bares' => [
            'nome' => 'Cantinas e bares',
            'perguntas' => ['quem-pode-usar-as-cantinas'],
        ],
        'requisicao-e-renovacao' => [
            'nome' => 'Requisição e renovação',
            'perguntas' => ['quantos-livros-posso-requisitar', 'como-renovo-um-emprestimo'],
        ],
        'acesso-remoto' => [
            'nome' => 'Acesso remoto',
            'perguntas' => ['como-acedo-as-bases-de-dados-fora-do-campus'],
        ],
        'preparar-a-partida' => [
            'nome' => 'Preparar a partida',
            'perguntas' => ['que-documentos-preciso-antes-de-partir-em-erasmus', 'como-sao-reconhecidas-as-unidades-curriculares-feitas-em-erasmus', 'como-me-candidato-a-uma-residencia'],
        ],
    ];

    /**
     * Perguntas e respostas (HTML, como sai do editor do backoffice).
     *
     * @var array<string, array{pergunta: string, resposta: string, publicada?: bool}>
     */
    private const PERGUNTAS = [
        'como-faco-a-primeira-matricula' => [
            'pergunta' => 'Como faço a primeira matrícula?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a explicação oficial do processo de matrícula. Uma resposta deste tipo costuma indicar os passos por ordem:</p><ol><li>Confirmar a colocação.</li><li>Preparar os documentos pedidos.</li><li>Submeter a matrícula no portal indicado pelos Serviços Académicos.</li></ol>',
        ],
        'que-documentos-preciso-para-me-matricular' => [
            'pergunta' => 'Que documentos preciso para me matricular?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a lista oficial de documentos. Esta pergunta aparece em dois temas (Primeira matrícula e Estudantes internacionais), mas a resposta é escrita uma só vez.</p>',
        ],
        'como-me-inscrevo-nas-unidades-curriculares' => [
            'pergunta' => 'Como me inscrevo nas unidades curriculares?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a explicação de como e onde se faz a inscrição nas unidades curriculares de cada ano.</p>',
        ],
        'posso-alterar-a-inscricao-depois-de-a-submeter' => [
            'pergunta' => 'Posso alterar a inscrição depois de a submeter?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a indicação de se, quando e como é possível alterar uma inscrição já submetida.</p>',
        ],
        'como-peco-o-reconhecimento-de-estudos-feitos-no-estrangeiro' => [
            'pergunta' => 'Como peço o reconhecimento de estudos feitos no estrangeiro?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará o procedimento oficial de reconhecimento, com a indicação dos documentos e do serviço responsável.</p>',
        ],
        'quais-sao-as-formas-de-pagamento-das-propinas' => [
            'pergunta' => 'Quais são as formas de pagamento das propinas?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficarão os meios de pagamento aceites. Por exemplo:</p><ul><li>Referência multibanco.</li><li>Outro meio indicado pelos serviços.</li></ul>',
        ],
        'posso-pagar-as-propinas-em-prestacoes' => [
            'pergunta' => 'Posso pagar as propinas em prestações?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a informação oficial sobre o pagamento faseado. Esta pergunta aparece nos temas Pagamento de propinas e Isenções e reduções.</p>',
        ],
        'o-que-acontece-se-pagar-uma-propina-fora-do-prazo' => [
            'pergunta' => 'O que acontece se pagar uma propina fora do prazo?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficarão as consequências de um pagamento em atraso, tal como definidas no regulamento em vigor.</p>',
        ],
        'quem-pode-pedir-isencao-ou-reducao-de-propinas' => [
            'pergunta' => 'Quem pode pedir isenção ou redução de propinas?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficarão as situações previstas no regulamento e a forma de fazer o pedido.</p>',
        ],
        'como-peco-uma-certidao-de-matricula' => [
            'pergunta' => 'Como peço uma certidão de matrícula?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a explicação de onde e como se pede uma certidão de matrícula.</p>',
        ],
        'quanto-tempo-demora-a-emissao-de-uma-certidao' => [
            'pergunta' => 'Quanto tempo demora a emissão de uma certidão?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará o tempo de emissão indicado pelos Serviços Académicos.</p>',
        ],
        'como-me-candidato-a-uma-bolsa-de-estudo' => [
            'pergunta' => 'Como me candidato a uma bolsa de estudo?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficarão os passos da candidatura e a ligação para a plataforma onde é submetida.</p>',
        ],
        'a-bolsa-de-estudo-cobre-a-propina' => [
            'pergunta' => 'A bolsa de estudo cobre a propina?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a relação entre a bolsa e o pagamento da propina. Esta pergunta aparece nos Serviços Académicos e na Ação Social.</p>',
        ],
        'como-me-candidato-a-uma-residencia' => [
            'pergunta' => 'Como me candidato a uma residência?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará o processo de candidatura às residências. Esta pergunta aparece na Ação Social e no Internacional.</p>',
        ],
        'posso-ficar-na-residencia-durante-as-ferias' => [
            'pergunta' => 'Posso ficar na residência durante as férias?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficarão as regras de utilização das residências fora do período letivo.</p>',
        ],
        'quem-pode-usar-as-cantinas' => [
            'pergunta' => 'Quem pode usar as cantinas?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará quem pode usar as cantinas e os bares e como funciona o acesso.</p>',
        ],
        'quantos-livros-posso-requisitar' => [
            'pergunta' => 'Quantos livros posso requisitar?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará o número de obras e o período de empréstimo para cada tipo de utilizador.</p>',
        ],
        'como-renovo-um-emprestimo' => [
            'pergunta' => 'Como renovo um empréstimo?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a explicação de como renovar um empréstimo, presencialmente ou online.</p>',
        ],
        'como-acedo-as-bases-de-dados-fora-do-campus' => [
            'pergunta' => 'Como acedo às bases de dados fora do campus?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficarão as instruções de acesso remoto aos recursos digitais da biblioteca.</p>',
        ],
        'que-documentos-preciso-antes-de-partir-em-erasmus' => [
            'pergunta' => 'Que documentos preciso antes de partir em Erasmus+?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a lista de documentos a tratar antes da mobilidade, como o acordo de estudos.</p>',
        ],
        'como-sao-reconhecidas-as-unidades-curriculares-feitas-em-erasmus' => [
            'pergunta' => 'Como são reconhecidas as unidades curriculares feitas em Erasmus+?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> aqui ficará a explicação do reconhecimento das unidades curriculares feitas durante a mobilidade.</p>',
        ],
        // Rascunho sem tema, para demonstrar o filtro "Sem tema" e o estado "por publicar".
        'existe-epoca-especial-de-exames' => [
            'pergunta' => 'Existe época especial de exames?',
            'resposta' => '<p><strong>Resposta de exemplo:</strong> rascunho por rever e ainda sem tema.</p>',
            'publicada' => false,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $posicoes = array_flip(array_keys(self::SERVICOS));
        $servicos = collect(self::SERVICOS)->map(fn (array $dados, string $slug) => Servico::updateOrCreate(
            ['slug' => $slug],
            ['nome' => $dados['nome'], 'descricao' => $dados['descricao'], 'ordem' => $posicoes[$slug] + 1, 'ativo' => true, ...$this->ingles('servicos', $slug)],
        ));

        // VERSÃO 0: respostas por tipo de pessoa desativadas a pedido do Dr. Joaquim Pombo.
        // Para reativar, descomentar os blocos marcados com «VERSÃO 0».
        // $tipos = collect(self::TIPOS_PESSOA)->map(fn (array $dados, string $slug) => TipoPessoa::updateOrCreate(
        //     ['slug' => $slug],
        //     ['nome' => $dados['nome'], 'ordem' => $dados['ordem'], 'ativo' => true, ...$this->ingles('tipos', $slug)],
        // ));

        $responsaveis = $this->responsaveis();

        $perguntas = collect(self::PERGUNTAS)->map(fn (array $dados, string $slug) => Pergunta::updateOrCreate(
            ['slug' => $slug],
            [
                'servico_id' => $servicos->get($responsaveis[$slug] ?? '')?->id,
                'pergunta' => $dados['pergunta'],
                'resposta' => $dados['resposta'],
                'publicada' => $dados['publicada'] ?? true,
                ...$this->ingles('perguntas', $slug),
            ],
        ));

        // VERSÃO 0: respostas por tipo de pessoa desativadas.
        // // Exemplo de uma pergunta com respostas diferentes conforme o tipo de pessoa.
        // foreach (self::TIPOS_PESSOA as $slug => $dados) {
        //     $nomeEn = self::INGLES['tipos'][$slug]['nome_en'];
        //
        //     $perguntas->get('quantos-livros-posso-requisitar')->respostasPorTipo()->updateOrCreate(
        //         ['tipo_pessoa_id' => $tipos->get($slug)->id],
        //         [
        //             'resposta' => "<p><strong>Resposta de exemplo para {$dados['nome']}:</strong> aqui ficará o número de obras e o prazo aplicáveis a este tipo de utilizador.</p>",
        //             'resposta_en' => "<p><strong>Example answer for {$nomeEn}:</strong> the number of items and the loan period for this type of user will go here.</p>",
        //         ],
        //     );
        // }

        // Cada serviço tem as suas categorias e os seus temas, mesmo quando têm o mesmo nome
        // dos de outro. As perguntas é que são as mesmas em todos.
        foreach ($servicos as $slugServico => $servico) {
            $temas = collect();

            foreach (self::SERVICOS[$slugServico]['categorias'] as $i => $slugCategoria) {
                foreach (self::CATEGORIAS[$slugCategoria]['temas'] as $slugTema) {
                    $temas[$slugTema] ??= $this->tema($servico, $slugTema, $perguntas);
                }

                $categoria = Categoria::updateOrCreate(
                    ['servico_id' => $servico->id, 'slug' => $slugCategoria],
                    ['nome' => self::CATEGORIAS[$slugCategoria]['nome'], 'ordem' => $i + 1, 'ativo' => true, ...$this->ingles('categorias', $slugCategoria)],
                );
                $categoria->temas()->sync($this->comOrdem($temas, self::CATEGORIAS[$slugCategoria]['temas']));
            }
        }
    }

    /**
     * Tema de um serviço, com as suas perguntas por ordem.
     *
     * @param  Collection<string, Pergunta>  $perguntas
     */
    private function tema(Servico $servico, string $slug, Collection $perguntas): Tema
    {
        $tema = Tema::updateOrCreate(
            ['servico_id' => $servico->id, 'slug' => $slug],
            ['nome' => self::TEMAS[$slug]['nome'], 'ativo' => true, ...$this->ingles('temas', $slug)],
        );
        $tema->perguntas()->sync($this->comOrdem($perguntas, self::TEMAS[$slug]['perguntas']));

        return $tema;
    }

    /**
     * Serviço responsável por cada pergunta: o primeiro serviço (pela ordem da página inicial)
     * onde aparece. As que aparecem também noutros serviços demonstram a reutilização: por
     * exemplo, "A bolsa de estudo cobre a propina?" é dos Serviços Académicos e é usada pela
     * Ação Social.
     *
     * @return array<string, string> [slug da pergunta => slug do serviço]
     */
    private function responsaveis(): array
    {
        // O rascunho sem tema não está em nenhum serviço, por isso é indicado aqui.
        $responsaveis = ['existe-epoca-especial-de-exames' => 'servicos-academicos'];

        foreach (self::SERVICOS as $servico => $dados) {
            foreach ($dados['categorias'] as $categoria) {
                foreach (self::CATEGORIAS[$categoria]['temas'] as $tema) {
                    foreach (self::TEMAS[$tema]['perguntas'] as $pergunta) {
                        $responsaveis[$pergunta] ??= $servico;
                    }
                }
            }
        }

        return $responsaveis;
    }

    /**
     * Campos em inglês de um registo (vazio se não houver tradução de exemplo).
     *
     * @return array<string, string>
     */
    private function ingles(string $tipo, string $slug): array
    {
        return self::INGLES[$tipo][$slug] ?? [];
    }

    /**
     * Transforma uma lista de slugs no formato do sync(): [id => ['ordem' => posição]].
     *
     * @param  Collection<string, Model>  $registos
     * @param  list<string>  $slugs
     * @return array<int, array{ordem: int}>
     */
    private function comOrdem(Collection $registos, array $slugs): array
    {
        return collect($slugs)
            ->mapWithKeys(fn (string $slug, int $i) => [$registos[$slug]->id => ['ordem' => $i + 1]])
            ->all();
    }
}
