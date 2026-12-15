<?php

namespace Tests\Feature;

use App\Filament\Resources\Categorias\Pages\CreateCategoria;
use App\Filament\Resources\Categorias\Pages\EditCategoria;
use App\Filament\Resources\Categorias\Pages\ListCategorias;
use App\Filament\Resources\Categorias\RelationManagers\TemasRelationManager;
use App\Filament\Resources\Perguntas\Pages\ListPerguntas;
use App\Filament\Resources\Servicos\Pages\EditServico;
use App\Filament\Resources\Servicos\RelationManagers\CategoriasRelationManager;
use App\Filament\Resources\Temas\Pages\CreateTema;
use App\Filament\Resources\Temas\Pages\EditTema;
use App\Filament\Resources\Temas\Pages\ListTemas;
use App\Filament\Resources\Temas\RelationManagers\PerguntasRelationManager;
use App\Models\Categoria;
use App\Models\Pergunta;
use App\Models\Servico;
use App\Models\Tema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "A organização é de cada serviço, as respostas são partilhadas": as categorias e os temas
 * são de um só serviço; as perguntas podem estar nos temas de qualquer um.
 */
class CategoriasETemasDeCadaServicoTest extends TestCase
{
    use RefreshDatabase;

    private Servico $academicos;

    private Servico $cis;

    private Categoria $candidaturas;

    private Tema $matricula;

    private Pergunta $documentos;

    private Pergunta $prazo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->academicos = Servico::create(['nome' => 'Serviços Académicos', 'slug' => 'servicos-academicos']);
        $this->cis = Servico::create(['nome' => 'CIS', 'slug' => 'cis']);

        $this->candidaturas = $this->academicos->categorias()->create(['nome' => 'Candidaturas', 'slug' => 'candidaturas']);
        $this->matricula = $this->tema('Primeira matrícula', $this->academicos);
        $this->candidaturas->temas()->attach($this->matricula);
        $this->documentos = $this->pergunta('Que documentos preciso?', 'documentos');
        $this->prazo = $this->pergunta('Qual é o prazo?', 'prazo');
        $this->matricula->perguntas()->attach([$this->documentos->id => ['ordem' => 2], $this->prazo->id => ['ordem' => 1]]);

        $this->actingAs($this->editorDe($this->cis));
    }

    public function test_o_editor_so_ve_as_suas_categorias_e_os_seus_temas(): void
    {
        $categoria = $this->cis->categorias()->create(['nome' => 'Contas', 'slug' => 'contas']);
        $tema = $this->tema('Primeiro acesso', $this->cis);

        Livewire::test(ListCategorias::class)
            ->assertCanSeeTableRecords([$categoria])
            ->assertCanNotSeeTableRecords([$this->candidaturas]);
        Livewire::test(ListTemas::class)
            ->assertCanSeeTableRecords([$tema])
            ->assertCanNotSeeTableRecords([$this->matricula]);
        $this->get("/admin/categorias/{$this->candidaturas->id}/edit")->assertNotFound();
        $this->get("/admin/temas/{$this->matricula->id}/edit")->assertNotFound();
    }

    public function test_dois_servicos_podem_ter_categorias_com_o_mesmo_endereco(): void
    {
        $dados = ['nome' => 'Candidaturas', 'slug' => 'candidaturas', 'servico_id' => $this->cis->id];

        Livewire::test(CreateCategoria::class)->fillForm($dados)->call('create')->assertHasNoFormErrors();
        $this->get('/cis/candidaturas')->assertOk();
        $this->get('/servicos-academicos/candidaturas')->assertOk()->assertSee('Primeira matrícula');

        // Dentro do mesmo serviço, o endereço não se pode repetir.
        Livewire::test(CreateCategoria::class)->fillForm($dados)->call('create')->assertHasFormErrors(['slug']);
    }

    public function test_um_tema_so_aparece_em_categorias_do_seu_servico(): void
    {
        $contas = $this->cis->categorias()->create(['nome' => 'Contas', 'slug' => 'contas']);
        $dados = ['nome' => 'Primeiro acesso', 'slug' => 'primeiro-acesso', 'servico_id' => $this->cis->id];

        Livewire::test(CreateTema::class)
            ->fillForm([...$dados, 'categorias' => [$this->candidaturas->id]])
            ->call('create')
            ->assertHasFormErrors(['categorias.0']);

        Livewire::test(CreateTema::class)
            ->fillForm([...$dados, 'categorias' => [$contas->id]])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(['primeiro-acesso'], $contas->temas()->pluck('slug')->all());
    }

    public function test_criar_a_partir_da_pagina_da_categoria_ja_traz_a_categoria_escolhida(): void
    {
        $contas = $this->cis->categorias()->create(['nome' => 'Contas', 'slug' => 'contas']);

        Livewire::withQueryParams(['servico' => $this->cis->id, 'categoria' => $contas->id])
            ->test(CreateTema::class)
            ->assertFormSet(['servico_id' => $this->cis->id, 'categorias' => [$contas->id]]);
    }

    public function test_o_servico_de_uma_categoria_nao_muda_depois_de_criada(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditCategoria::class, ['record' => $this->candidaturas->getRouteKey()])
            ->assertFormFieldIsDisabled('servico_id')
            ->fillForm(['servico_id' => $this->cis->id, 'nome' => 'Candidaturas e matrículas'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($this->academicos->id, $this->candidaturas->fresh()->servico_id);
        $this->assertSame('Candidaturas e matrículas', $this->candidaturas->fresh()->nome);
    }

    public function test_copia_uma_categoria_de_outro_servico_como_ponto_de_partida(): void
    {
        Livewire::test(CategoriasRelationManager::class, ['ownerRecord' => $this->cis, 'pageClass' => EditServico::class])
            ->callTableAction('copiarCategoria', data: ['categoria_id' => $this->candidaturas->id])
            ->assertHasNoTableActionErrors();

        $copia = $this->cis->categorias()->sole();
        $tema = $copia->temas()->sole();
        $this->assertSame(['candidaturas', 'primeira-matricula'], [$copia->slug, $tema->slug]);
        $this->assertSame($this->cis->id, $tema->servico_id);
        // As mesmas perguntas, pela mesma ordem, sem as copiar.
        $this->assertSame([$this->prazo->id, $this->documentos->id], $tema->perguntas()->pluck('perguntas.id')->all());
        $this->assertSame(2, Pergunta::count());

        // A partir daqui são independentes.
        $tema->update(['nome' => 'Começar']);
        $tema->perguntas()->detach($this->prazo);
        $this->assertSame('Primeira matrícula', $this->matricula->fresh()->nome);
        $this->assertSame(2, $this->matricula->perguntas()->count());
    }

    public function test_copia_um_tema_de_outro_servico_para_uma_categoria_sua(): void
    {
        $contas = $this->cis->categorias()->create(['nome' => 'Contas', 'slug' => 'contas']);

        Livewire::test(TemasRelationManager::class, ['ownerRecord' => $contas, 'pageClass' => EditCategoria::class])
            ->callTableAction('copiarTema', data: ['tema_id' => $this->matricula->id])
            ->assertHasNoTableActionErrors();

        $copia = $contas->temas()->sole();
        $this->assertFalse($copia->is($this->matricula));
        $this->assertSame($this->cis->id, $copia->servico_id);
        $this->get('/cis/contas/primeira-matricula')->assertOk()->assertSee('Que documentos preciso?');
    }

    public function test_adiciona_a_um_tema_seu_uma_pergunta_de_outro_servico(): void
    {
        $tema = $this->tema('Primeiro acesso', $this->cis);

        Livewire::test(PerguntasRelationManager::class, ['ownerRecord' => $tema, 'pageClass' => EditTema::class])
            ->callTableAction('attach', data: ['recordId' => [$this->documentos->id]])
            ->assertHasNoTableActionErrors();

        // Quando o responsável corrige a resposta, ela muda também no tema do CIS.
        $this->documentos->update(['resposta' => '<p>Resposta de exemplo: corrigida.</p>']);
        $this->assertSame('<p>Resposta de exemplo: corrigida.</p>', $tema->perguntas()->sole()->resposta);
    }

    public function test_retira_uma_pergunta_so_do_seu_servico(): void
    {
        $temas = [$this->tema('Primeiro acesso', $this->cis), $this->tema('Dúvidas', $this->cis)];
        $this->documentos->temas()->attach([$temas[0]->id, $temas[1]->id]);

        Livewire::test(ListPerguntas::class)
            ->callTableAction('retirarDoServico', $this->documentos)
            ->assertHasNoTableActionErrors()
            ->assertCanNotSeeTableRecords([$this->documentos]);

        $this->assertSame([$this->matricula->id], $this->documentos->temas()->pluck('temas.id')->all());
    }

    public function test_quem_tem_varios_servicos_escolhe_de_qual_retira(): void
    {
        $biblioteca = Servico::create(['nome' => 'Biblioteca', 'slug' => 'biblioteca']);
        $doCis = $this->tema('Primeiro acesso', $this->cis);
        $daBiblioteca = $this->tema('Inscrição', $biblioteca);
        $this->documentos->temas()->attach([$doCis->id, $daBiblioteca->id]);
        $editor = $this->editorDe($this->cis);
        $editor->servicos()->attach($biblioteca);
        $this->actingAs($editor);

        Livewire::test(ListPerguntas::class)
            ->callTableAction('retirarDoServico', $this->documentos, ['servico_id' => null])
            ->assertHasTableActionErrors(['servico_id']);
        Livewire::test(ListPerguntas::class)
            ->callTableAction('retirarDoServico', $this->documentos, ['servico_id' => $biblioteca->id])
            ->assertHasNoTableActionErrors();

        $this->assertTrue($doCis->perguntas()->whereKey($this->documentos)->exists());
        $this->assertFalse($daBiblioteca->perguntas()->exists());
    }

    private function tema(string $nome, Servico $servico): Tema
    {
        return Tema::create(['servico_id' => $servico->id, 'nome' => $nome, 'slug' => str()->slug($nome)]);
    }

    private function pergunta(string $texto, string $slug): Pergunta
    {
        return Pergunta::create([
            'servico_id' => $this->academicos->id,
            'pergunta' => $texto,
            'slug' => $slug,
            'resposta' => '<p>Resposta de exemplo.</p>',
            'publicada' => true,
        ]);
    }

    private function editorDe(Servico $servico): User
    {
        $editor = User::factory()->create();
        $editor->servicos()->attach($servico);

        return $editor;
    }
}
