<?php

namespace Tests\Feature;

use App\Filament\Resources\Categorias\Pages\EditCategoria;
use App\Filament\Resources\Categorias\RelationManagers\TemasRelationManager;
use App\Filament\Resources\Perguntas\Pages\EditPergunta;
use App\Filament\Resources\Servicos\Pages\EditServico;
use App\Filament\Resources\Servicos\RelationManagers\CategoriasRelationManager;
use App\Filament\Resources\Temas\Pages\EditTema;
use App\Filament\Resources\Temas\RelationManagers\PerguntasRelationManager;
use App\Models\Categoria;
use App\Models\Pergunta;
use App\Models\Servico;
use App\Models\Tema;
use App\Models\TipoPessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BackofficeTest extends TestCase
{
    use RefreshDatabase;

    public function test_grava_os_contactos_do_servico_e_so_aceita_paginas_http(): void
    {
        $servico = Servico::create(['nome' => 'Biblioteca', 'slug' => 'biblioteca']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditServico::class, ['record' => $servico->getRouteKey()])
            ->fillForm(['pagina_url' => 'javascript://example.com/%0Aalert(1)'])
            ->call('save')
            ->assertHasFormErrors(['pagina_url']);

        Livewire::test(EditServico::class, ['record' => $servico->getRouteKey()])
            ->fillForm([
                'email' => 'biblioteca@example.com',
                'telefone' => '+351 200 000 000',
                'horario' => 'Dias úteis, das 9h às 17h',
                'pagina_url' => 'https://example.com/biblioteca',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($servico->fresh()->temContactos());
        $this->assertSame('https://example.com/biblioteca', $servico->fresh()->pagina_url);
    }

    public function test_quem_nao_tem_sessao_e_enviado_para_o_login(): void
    {
        $this->get('/admin/perguntas')->assertRedirect('/admin/login');
    }

    public function test_o_editor_gere_o_conteudo_do_seu_servico(): void
    {
        [$servico, $categoria, $tema, $pergunta] = $this->conteudoLigado();
        $editor = User::factory()->create();
        $editor->servicos()->attach($servico);
        $this->actingAs($editor);

        foreach (['categorias', 'temas', 'perguntas'] as $recurso) {
            $this->get("/admin/{$recurso}")->assertOk();
            $this->get("/admin/{$recurso}/create")->assertOk();
        }

        // Só o administrador cria serviços.
        $this->get('/admin/servicos')->assertOk();
        $this->get('/admin/servicos/create')->assertForbidden();

        $this->get("/admin/servicos/{$servico->id}/edit")->assertOk();
        $this->get("/admin/categorias/{$categoria->id}/edit")->assertOk();
        $this->get("/admin/temas/{$tema->id}/edit")->assertOk();
        $this->get("/admin/perguntas/{$pergunta->id}/edit")->assertOk();

        // Os relation managers carregam depois da página, por isso são testados à parte.
        Livewire::test(CategoriasRelationManager::class, ['ownerRecord' => $servico, 'pageClass' => EditServico::class])
            ->assertOk()
            ->assertCanSeeTableRecords([$categoria]);
        Livewire::test(TemasRelationManager::class, ['ownerRecord' => $categoria, 'pageClass' => EditCategoria::class])
            ->assertOk()
            ->assertCanSeeTableRecords([$tema]);
        Livewire::test(PerguntasRelationManager::class, ['ownerRecord' => $tema, 'pageClass' => EditTema::class])
            ->assertOk()
            ->assertCanSeeTableRecords([$pergunta]);
    }

    public function test_o_backoffice_gere_tipos_de_pessoa_e_respostas_por_tipo(): void
    {
        // VERSÃO 0: respostas por tipo de pessoa desativadas (ver «VERSÃO 0» no código).
        $this->markTestSkipped('Versão 0: respostas por tipo de pessoa desativadas.');

        [, , , $pergunta] = $this->conteudoLigado();
        $tipo = TipoPessoa::create(['nome' => 'Estudante', 'slug' => 'estudante']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/tipo-pessoas')->assertOk();
        $this->get('/admin/tipo-pessoas/create')->assertOk();

        Livewire::test(EditPergunta::class, ['record' => $pergunta->getRouteKey()])
            ->fillForm([
                'respostasPorTipo' => [
                    ['tipo_pessoa_id' => $tipo->id, 'resposta' => '<p>Resposta para estudantes.</p>'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pergunta_tipo_pessoa', [
            'pergunta_id' => $pergunta->id,
            'tipo_pessoa_id' => $tipo->id,
            'resposta' => '<p>Resposta para estudantes.</p>',
        ]);
    }

    public function test_o_editor_nao_gere_utilizadores(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Utilizadores');
    }

    public function test_o_admin_gere_utilizadores(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get('/admin/users')->assertOk();
        $this->get('/admin/users/create')->assertOk();
        $this->get("/admin/users/{$admin->id}/edit")->assertOk();
    }

    /**
     * @return array{Servico, Categoria, Tema, Pergunta}
     */
    private function conteudoLigado(): array
    {
        $servico = Servico::create(['nome' => 'Biblioteca', 'slug' => 'biblioteca']);
        $categoria = Categoria::create(['servico_id' => $servico->id, 'nome' => 'Empréstimos', 'slug' => 'emprestimos']);
        $tema = Tema::create(['servico_id' => $servico->id, 'nome' => 'Renovações', 'slug' => 'renovacoes']);
        $pergunta = Pergunta::create([
            'servico_id' => $servico->id,
            'pergunta' => 'Como renovo um empréstimo?',
            'slug' => 'como-renovo-um-emprestimo',
            'resposta' => '<p>Resposta de exemplo.</p>',
        ]);

        $servico->categorias()->attach($categoria);
        $categoria->temas()->attach($tema);
        $tema->perguntas()->attach($pergunta);

        return [$servico, $categoria, $tema, $pergunta];
    }
}
