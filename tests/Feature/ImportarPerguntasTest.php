<?php

namespace Tests\Feature;

use App\Filament\Resources\Perguntas\Pages\ListPerguntas;
use App\Models\Categoria;
use App\Models\Pergunta;
use App\Models\Servico;
use App\Models\Tema;
use App\Models\User;
use App\Services\ImportarPerguntas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class ImportarPerguntasTest extends TestCase
{
    use RefreshDatabase;

    private Servico $biblioteca;

    private Servico $acaoSocial;

    private Tema $emprestimos;

    private Tema $bolsas;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->biblioteca = Servico::create(['nome' => 'Biblioteca', 'slug' => 'biblioteca']);
        $this->acaoSocial = Servico::create(['nome' => 'Ação Social', 'slug' => 'acao-social']);
        $this->emprestimos = $this->tema('Empréstimos', $this->biblioteca);
        $this->bolsas = $this->tema('Bolsas', $this->acaoSocial);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_cria_as_perguntas_como_rascunho_no_tema_e_no_servico_certos(): void
    {
        $antiga = $this->pergunta('Já cá estava?', $this->biblioteca);
        $this->emprestimos->perguntas()->attach($antiga);

        $resultado = $this->importar(<<<'CSV'
            Pergunta;Resposta;Tema
            Como renovo um empréstimo?;Resposta de exemplo: no portal.;Empréstimos
            Quem tem direito a bolsa?;"Resposta de exemplo: primeira linha; com ponto e vírgula.
            Segunda linha.

            Outro <parágrafo>.";BOLSAS
            CSV);

        $this->assertSame(['criadas' => 2, 'ligadas' => 0, 'por_importar' => [], 'erro' => null], $resultado);

        $renovar = Pergunta::firstWhere('slug', 'como-renovo-um-emprestimo');
        $this->assertFalse($renovar->publicada);
        $this->assertSame($this->biblioteca->id, $renovar->servico_id);
        $this->assertSame('<p>Resposta de exemplo: no portal.</p>', $renovar->resposta);
        $this->assertSame(1, $renovar->versoes()->count());
        // Vai para o fim do tema.
        $this->assertSame([$antiga->id, $renovar->id], $this->emprestimos->perguntas()->pluck('perguntas.id')->all());

        $bolsa = Pergunta::firstWhere('pergunta', 'Quem tem direito a bolsa?');
        $this->assertSame($this->acaoSocial->id, $bolsa->servico_id);
        $this->assertSame(
            '<p>Resposta de exemplo: primeira linha; com ponto e vírgula.<br>Segunda linha.</p><p>Outro &lt;parágrafo&gt;.</p>',
            $bolsa->resposta,
        );
    }

    public function test_deteta_as_colunas_pelos_titulos_em_qualquer_ordem(): void
    {
        $analise = $this->analisar(<<<'CSV'
            N.º,Tema da pergunta,Resposta à pergunta,Texto da pergunta
            1,Bolsas,Resposta de exemplo.,Há bolsas?
            CSV);

        $this->assertNull($analise['erro']);
        $this->assertSame('«Texto da pergunta»', $analise['colunas']['pergunta']);
        $this->assertSame('«Resposta à pergunta»', $analise['colunas']['resposta']);
        $this->assertSame('«Tema da pergunta»', $analise['colunas']['tema']);
        $this->assertSame(['«N.º»'], $analise['ignoradas']);
        $this->assertSame([ImportarPerguntas::NOVA], $this->estados($analise));
    }

    public function test_deteta_as_colunas_pelo_conteudo_quando_nao_ha_titulos(): void
    {
        $analise = $this->analisar(<<<'CSV'
            Biblioteca;Empréstimos;Resposta de exemplo, bastante comprida.;Qual é o serviço responsável?
            Ação Social;Bolsas;Resposta de exemplo, também comprida.;Há bolsas?
            CSV);

        $this->assertNull($analise['erro']);
        $this->assertSame(
            ['servico' => 'coluna 1', 'tema' => 'coluna 2', 'pergunta' => 'coluna 4', 'resposta' => 'coluna 3'],
            $analise['colunas'],
        );
        $this->assertSame([1, 2], array_column($analise['linhas'], 'numero'));
        $this->assertSame([ImportarPerguntas::NOVA, ImportarPerguntas::NOVA], $this->estados($analise));
    }

    public function test_le_ficheiros_gravados_pelo_excel(): void
    {
        $csv = "Pergunta;Resposta;Tema\r\nHá empréstimos?;Resposta de exemplo: até às 17h.;Empréstimos\r\n";

        foreach ([
            'Windows-1252' => mb_convert_encoding($csv, 'Windows-1252', 'UTF-8'),
            'UTF-8 com BOM' => "\xEF\xBB\xBF".$csv,
            'UTF-16' => "\xFF\xFE".mb_convert_encoding($csv, 'UTF-16LE', 'UTF-8'),
        ] as $formato => $conteudo) {
            $linha = $this->analisar($conteudo)['linhas'][0];

            $this->assertSame('Há empréstimos?', $linha['pergunta'], $formato);
            $this->assertSame(ImportarPerguntas::NOVA, $linha['estado'], $formato);
        }
    }

    public function test_avisa_quando_falta_uma_coluna_ou_o_ficheiro_nao_serve(): void
    {
        $this->assertStringContainsString('está o tema.', $this->analisar("Pergunta;Resposta\nHá bolsas?;Resposta de exemplo.")['erro']);
        $this->assertStringContainsString('está a resposta.', $this->analisar("Pergunta;Tema\nHá bolsas?;Bolsas")['erro']);
        $this->assertStringContainsString('vazio', $this->analisar('')['erro']);
        $this->assertStringContainsString('só tem os títulos', $this->analisar('Pergunta;Resposta;Tema')['erro']);
        $this->assertStringContainsString('Excel', $this->analisar("PK\x03\x04abc")['erro']);
    }

    public function test_avisa_o_que_falta_em_cada_linha_e_importa_as_outras(): void
    {
        $csv = <<<'CSV'
            Pergunta;Resposta;Tema
            ;Resposta de exemplo.;Bolsas
            Sem resposta?;;Bolsas
            Sem tema?;Resposta de exemplo.;

            Tema errado?;Resposta de exemplo.;Bolsaz
            Sem aspas?;Resposta; partida.;Bolsas
            Está certa?;Resposta de exemplo.;Bolsas
            CSV;

        $mensagens = array_column($this->analisar($csv)['linhas'], 'mensagem', 'numero');
        $this->assertStringContainsString('Falta a pergunta.', $mensagens[2]);
        $this->assertStringContainsString('Falta a resposta.', $mensagens[3]);
        $this->assertStringContainsString('Falta o tema.', $mensagens[4]);
        $this->assertStringContainsString('O tema «Bolsaz» não existe.', $mensagens[6]);
        $this->assertStringContainsString('mais colunas', $mensagens[7]);

        $resultado = $this->importar($csv);
        $this->assertSame(1, $resultado['criadas']);
        $this->assertSame([2, 3, 4, 6, 7], $resultado['por_importar']);
        $this->assertSame(['Está certa?'], Pergunta::pluck('pergunta')->all());
        $this->assertDatabaseMissing('temas', ['nome' => 'Bolsaz']);
    }

    public function test_um_tema_com_o_mesmo_nome_em_dois_servicos_precisa_da_coluna_servico(): void
    {
        $outro = $this->tema('Bolsas', $this->biblioteca);

        $linha = $this->analisar("Pergunta;Resposta;Tema\nHá bolsas?;Resposta de exemplo.;Bolsas")['linhas'][0];
        $this->assertSame(ImportarPerguntas::ERRO, $linha['estado']);
        $this->assertStringContainsString('coluna «Serviço»', $linha['mensagem']);

        $csv = "Pergunta;Resposta;Tema;Serviço\nHá bolsas?;Resposta de exemplo.;Bolsas;biblioteca\nE aqui?;Resposta de exemplo.;Bolsas;Reitoria";
        $analise = $this->analisar($csv);
        $this->assertSame([ImportarPerguntas::NOVA, ImportarPerguntas::ERRO], $this->estados($analise));
        $this->assertTrue($analise['linhas'][0]['tema']->is($outro));
        $this->assertStringContainsString('O serviço «Reitoria» não existe.', $analise['linhas'][1]['mensagem']);
    }

    public function test_uma_pergunta_que_ja_existe_so_e_ligada_ao_tema(): void
    {
        $existente = $this->pergunta('Como renovo um empréstimo?', $this->biblioteca);
        $this->emprestimos->perguntas()->attach($existente);

        $resultado = $this->importar(<<<'CSV'
            Pergunta;Resposta;Tema
            como renovo um emprestimo;Outra resposta.;Bolsas
            Como renovo um empréstimo?;Outra resposta.;Empréstimos
            CSV);

        $this->assertSame(0, $resultado['criadas']);
        $this->assertSame(1, $resultado['ligadas']);
        $this->assertSame(1, Pergunta::count());
        $this->assertSame('<p>Resposta de exemplo.</p>', $existente->fresh()->resposta);
        $this->assertSame($this->biblioteca->id, $existente->fresh()->servico_id);
        $this->assertTrue($this->bolsas->perguntas()->whereKey($existente)->exists());
    }

    public function test_a_mesma_pergunta_em_dois_temas_do_ficheiro_fica_uma_so(): void
    {
        $resultado = $this->importar(<<<'CSV'
            Pergunta;Resposta;Tema
            Qual é o horário?;Resposta de exemplo.;Empréstimos
            Qual é o horário?;;Bolsas
            Qual é o horário?;Resposta de exemplo.;Bolsas
            CSV);

        $this->assertSame([1, 1], [$resultado['criadas'], $resultado['ligadas']]);
        $this->assertSame(1, Pergunta::count());
        $this->assertEqualsCanonicalizing([$this->emprestimos->id, $this->bolsas->id], Pergunta::first()->temas->modelKeys());
    }

    public function test_uma_resposta_em_html_fica_sem_o_que_e_perigoso(): void
    {
        $this->importar("Pergunta;Resposta;Tema\nHá bolsas?;<p onclick=x>Resposta <strong>de exemplo</strong></p><script>alert(1)</script>;Bolsas");

        $this->assertSame('<p>Resposta <strong>de exemplo</strong></p>', Pergunta::first()->resposta);
    }

    public function test_o_editor_so_importa_para_os_temas_dos_seus_servicos(): void
    {
        $editor = User::factory()->create();
        $editor->servicos()->attach($this->biblioteca);
        // Com o mesmo nome noutro serviço, não há dúvida: o editor só gere um deles.
        $this->tema('Empréstimos', $this->acaoSocial);

        $analise = $this->analisar("Pergunta;Resposta;Tema\nHá livros?;Resposta de exemplo.;Empréstimos\nHá bolsas?;Resposta de exemplo.;Bolsas", $editor);

        $this->assertSame([ImportarPerguntas::NOVA, ImportarPerguntas::ERRO], $this->estados($analise));
        $this->assertTrue($analise['linhas'][0]['tema']->is($this->emprestimos));
        $this->assertStringContainsString('não gere (Ação Social)', $analise['linhas'][1]['mensagem']);
    }

    public function test_o_backoffice_mostra_o_que_vai_acontecer_antes_de_gravar(): void
    {
        $this->actingAs($this->admin);
        $ficheiro = UploadedFile::fake()->createWithContent('perguntas.csv', "Pergunta;Resposta;Tema\nHá bolsas?;Resposta de exemplo.;Bolsas\nHá livros?;Resposta de exemplo.;Livros");

        $pagina = Livewire::test(ListPerguntas::class)
            ->mountAction('importarCsv')
            ->fillForm(['ficheiro' => $ficheiro])
            ->assertMountedActionModalSee('Vão ser importadas (1)')
            ->assertMountedActionModalSee('Não vão ser importadas (1)')
            ->assertMountedActionModalSee('O tema «Livros» não existe.');

        $this->assertSame(0, Pergunta::count());

        $pagina->callMountedAction()->assertHasNoFormErrors()->assertNotified('Importação concluída');

        $this->assertSame(['Há bolsas?'], Pergunta::pluck('pergunta')->all());
    }

    public function test_sem_nada_para_importar_a_janela_fica_aberta(): void
    {
        $this->actingAs($this->admin);
        $ficheiro = UploadedFile::fake()->createWithContent('perguntas.csv', "Pergunta;Resposta;Tema\nHá livros?;Resposta de exemplo.;Livros");

        Livewire::test(ListPerguntas::class)
            ->mountAction('importarCsv')
            ->fillForm(['ficheiro' => $ficheiro])
            ->callMountedAction()
            ->assertNotified('Nada foi importado')
            ->assertActionMounted('importarCsv');
    }

    public function test_um_editor_sem_servico_nao_ve_o_botao(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListPerguntas::class)->assertActionHidden('importarCsv');
    }

    private function tema(string $nome, Servico $servico): Tema
    {
        $tema = Tema::create(['servico_id' => $servico->id, 'nome' => $nome, 'slug' => str($nome)->slug()]);
        $categoria = Categoria::firstOrCreate(['servico_id' => $servico->id, 'nome' => 'Geral', 'slug' => 'geral']);
        $categoria->temas()->attach($tema);

        return $tema->refresh();
    }

    private function pergunta(string $texto, Servico $servico): Pergunta
    {
        return Pergunta::create([
            'servico_id' => $servico->id,
            'pergunta' => $texto,
            'slug' => str($texto)->slug(),
            'resposta' => '<p>Resposta de exemplo.</p>',
            'publicada' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function analisar(string $csv, ?User $user = null): array
    {
        return app(ImportarPerguntas::class)->analisar($csv, $user ?? $this->admin);
    }

    /**
     * @return array<string, mixed>
     */
    private function importar(string $csv): array
    {
        return app(ImportarPerguntas::class)->importar($csv, $this->admin);
    }

    /**
     * @param  array<string, mixed>  $analise
     * @return list<string>
     */
    private function estados(array $analise): array
    {
        return array_column($analise['linhas'], 'estado');
    }
}
