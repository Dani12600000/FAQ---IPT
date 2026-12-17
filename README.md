# FAQ do IPT

Perguntas frequentes do Instituto Politécnico de Tomar: site público, backoffice para editar o conteúdo e API JSON para integrar noutros sites.

Prova de conceito feita em voluntariado com o CIS (Centro de Informática e Sistemas). **O conteúdo incluído é apenas de exemplo**: não contém informação oficial do IPT.

## Ideia central

Cada resposta é escrita **uma vez** e aparece em todos os sítios onde faz falta.

```
Serviço ──1:N── Categoria ──N:M── Tema ──N:M── Pergunta (1 resposta geral + N respostas por tipo de pessoa)
└──────── do mesmo serviço ────────┘          └─ partilhada entre serviços
```

**A organização é de cada serviço, as respostas são partilhadas.** Cada categoria e cada tema são de um só serviço, que os cria, muda e ordena à vontade. A mesma pergunta pode estar em vários temas, de vários serviços, e a resposta escreve-se uma só vez. A **ordem** das perguntas é guardada na ligação ao tema, por isso a mesma pergunta pode ser a 1.ª num tema e a 5.ª noutro. A resposta geral serve todos; quando faz sentido, a pergunta pode ter ainda respostas específicas por tipo de pessoa (ver [Respostas por tipo de pessoa](#respostas-por-tipo-de-pessoa)).

## Índice

1. [Tecnologias](#tecnologias)
2. [Instalação para desenvolvimento](#instalação-para-desenvolvimento)
3. [Contas de teste](#contas-de-teste)
4. [Onde está cada coisa](#onde-está-cada-coisa)
5. [Base de dados](#base-de-dados)
6. [Respostas por tipo de pessoa](#respostas-por-tipo-de-pessoa)
7. [Português e inglês](#português-e-inglês)
8. [Site público](#site-público)
9. [Backoffice](#backoffice)
10. [API JSON](#api-json)
11. [Testes](#testes)
12. [Pôr em produção](#pôr-em-produção)
13. [Personalizar o aspeto](#personalizar-o-aspeto)
14. [Decisões e limitações conhecidas](#decisões-e-limitações-conhecidas)

## Tecnologias

| Área | Escolha |
| --- | --- |
| Linguagem | PHP **8.3 ou superior** (exigido pelo Laravel 13) |
| Framework | Laravel 13 |
| Backoffice | Filament 5 |
| Base de dados | MySQL 8.4 LTS (utf8mb4 / utf8mb4_unicode_ci) |
| Site público | Blade + CSS e JavaScript simples, **sem passo de compilação** (sem npm/Vite) |
| Testes | PHPUnit |

Extensões de PHP necessárias: as do [Laravel](https://laravel.com/docs/13.x/deployment#server-requirements) mais `pdo_mysql`, `intl` e `zip` (o Filament usa-as).

## Instalação para desenvolvimento

Pré-requisitos: PHP 8.3+, [Composer](https://getcomposer.org), Git e MySQL 8.4. Em Windows, o [Laravel Herd](https://herd.laravel.com) instala PHP e Composer de uma vez (não é preciso ativar o MySQL do Herd se já houver um MySQL instalado).

1. Obter o código e instalar as dependências:

   ```bash
   git clone <endereço-do-repositório> faq-ipt
   cd faq-ipt
   composer install
   ```

   O `composer install` também publica os ficheiros do Filament em `public/` (comando `filament:upgrade`).

2. Criar a base de dados vazia no MySQL:

   ```sql
   CREATE DATABASE faq_ipt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Criar o `.env` a partir do exemplo e gerar a chave da aplicação:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   No `.env`, preencher pelo menos `DB_PASSWORD` (e `DB_USERNAME` se não for `root`).

4. Criar as tabelas e o conteúdo de exemplo:

   ```bash
   php artisan migrate --seed
   ```

5. Arrancar o servidor de desenvolvimento:

   ```bash
   php artisan serve
   ```

   - Site público: <http://localhost:8000>
   - Backoffice: <http://localhost:8000/admin>
   - API: <http://localhost:8000/api/servicos>
   - Documentação da API: <http://localhost:8000/docs/api>

Para recomeçar do zero (apaga **todos** os dados): `php artisan migrate:fresh --seed`.

## Contas de teste

Criadas pelo seeder **só fora de produção** (`APP_ENV` diferente de `production`):

| Email | Papel | Palavra-passe |
| --- | --- | --- |
| `admin@ipt.test` | Administrador | `password` |
| `servicos-academicos@ipt.test` | Editor dos Serviços Académicos | `password` |
| `acao-social@ipt.test` | Editor da Ação Social | `password` |
| `biblioteca@ipt.test` | Editor da Biblioteca | `password` |
| `internacional@ipt.test` | Editor do Internacional | `password` |

O `php artisan db:seed` pode correr várias vezes: não duplica contas nem conteúdo. Cria também os tipos de pessoa de exemplo (Aluno, Docente e Funcionário) e uma pergunta da Biblioteca com respostas diferentes para cada um.

## Onde está cada coisa

```
app/
  Models/                       Servico, Categoria, Tema, Pergunta, PerguntaVersao, TipoPessoa,
                                RespostaPorTipo, Pesquisa, Avaliacao, User
                                + CategoriaTema, TemaPergunta (tabelas de ligação)
    Concerns/TemServicoResponsavel.php   serviço responsável de categorias, temas e perguntas
    Concerns/TemSlugPorServico.php       slug único dentro do serviço (categorias e temas)
  Http/Controllers/
    FaqController.php           páginas públicas e validação da cadeia de URLs
    PesquisaController.php      página de pesquisa (e resultados enquanto se escreve)
    AvaliacaoController.php     "Esta resposta foi útil?"
    Api/                        controladores da API JSON
  Http/Resources/               formato do JSON da API (API Resources)
  Services/PesquisaFaq.php      lógica da pesquisa, partilhada pelo site e pela API
  Services/PerguntasSemelhantes.php   perguntas parecidas com uma nova (no backoffice)
  Services/ImportarPerguntas.php      importar perguntas de um CSV (no backoffice)
  Services/LeitorCsv.php              ler um CSV: codificação e separador
  Filament/
    Resources/                  backoffice: um recurso por entidade (formulário, tabela, páginas)
    Widgets/                    painel de estatísticas do backoffice
    Forms/CamposComSlug.php     campo de nome + slug gerado automaticamente
    Forms/CampoServicoResponsavel.php   serviço de uma categoria, tema ou pergunta
    Tables/ListaVazia.php       texto de ajuda das listas sem registos
    Actions/CopiarDeOutroServicoAction.php   copiar uma categoria ou um tema de outro serviço
  Policies/                     quem pode fazer o quê (UserPolicy, ServicoPolicy e ConteudoPolicy
                                para categorias, temas e perguntas)
  Enums/Papel.php               papéis: admin e editor
database/
  migrations/                   estrutura da base de dados
  seeders/                      contas de teste e conteúdo de exemplo
resources/views/
  components/                   layout, breadcrumb, caixa de pesquisa, "foi útil?", JSON-LD
  faq/                          páginas do site público
  errors/404.blade.php          página "não encontrada" em português
public/css/site.css             estilos do site público
public/js/                      pesquisa enquanto se escreve e "foi útil?" (opcionais)
routes/web.php                  rotas do site público
routes/api.php                  rotas da API
lang/pt/ e lang/vendor/         traduções em português de Portugal
tests/Feature/                  testes
```

## Base de dados

| Tabela | Campos principais |
| --- | --- |
| `servicos` | nome, nome_en, slug (único), descricao, descricao_en, email, telefone, horario, horario_en, pagina_url (contactos, opcionais), **ordem** (ordem na página inicial), ativo |
| `categorias` | **servico_id** (o serviço a que pertence), nome, nome_en, slug (único no serviço), descricao, descricao_en, **ordem** (dentro do serviço), ativo |
| `temas` | **servico_id** (o serviço a que pertence), nome, nome_en, slug (único no serviço), descricao, descricao_en, ativo |
| `perguntas` | **servico_id** (responsável), origem_id e origem_versao (versão própria), pergunta, pergunta_en, slug, resposta (HTML), resposta_texto (sem HTML, para a pesquisa), resposta_en, resposta_texto_en, publicada, rever_ate (data de revisão, opcional) |
| `pergunta_versoes` | pergunta_id, numero, pergunta, resposta, pergunta_en, resposta_en, nota, user_id (autor), created_at |
| `tipo_pessoas` | nome, nome_en, slug (único), **ordem** (posição no seletor), ativo |
| `pergunta_tipo_pessoa` | pergunta_id, tipo_pessoa_id, resposta (HTML), resposta_texto (sem HTML, para a pesquisa), resposta_en, resposta_texto_en; o par pergunta/tipo é único |
| `servico_user` | servico_id, user_id (serviços de cada editor) |
| `categoria_tema` | categoria_id, tema_id, **ordem** |
| `tema_pergunta` | tema_id, pergunta_id, **ordem** |
| `pesquisas` | termo, resultados, idioma (`pt` ou `en`), created_at |
| `avaliacoes` | pergunta_id, util (sim/não), motivo e comentario (opcionais, só de quem respondeu "Não"), tratada_em (no backoffice), created_at |
| `users` | campos do Laravel + papel (`admin` ou `editor`) |

Regras:

- **Ordem:** a das categorias está em `categorias.ordem`; a dos temas numa categoria e a das perguntas num tema estão nas tabelas de ligação (`->withPivot('ordem')->orderByPivot('ordem')`). Um item novo sem ordem vai para o fim da lista (ver os modelos `Categoria`, `CategoriaTema` e `TemaPergunta`).
- **Um tema só aparece em categorias do seu serviço.** O backoffice só deixa escolher essas. O serviço de uma categoria ou de um tema não muda depois de criado: para o ter noutro serviço, copia-se.
- **Slugs:** dois serviços podem ter categorias ou temas com o mesmo slug (`/cis/candidaturas` e `/internacional/candidaturas`). O slug de uma pergunta é único em todo o site, por causa do URL `/p/{pergunta}`.
- **Ativo / publicada:** o que está desativado ou por publicar não aparece no site nem na API, mas não é apagado. Os filtros estão nos modelos: `Servico::ativos()`, `Categoria::ativas()`, `Tema::ativos()` e `Pergunta::publicadas()`.
- **Apagar** um item apaga também as suas ligações e, no caso das perguntas, as avaliações e as respostas por tipo; apagar um tipo apaga as respostas desse tipo.
- **`resposta_texto`** é preenchida automaticamente pelo modelo `Pergunta` sempre que a resposta muda, e pelo modelo `RespostaPorTipo` nas respostas específicas.
- **Respostas por tipo:** `pergunta_tipo_pessoa` guarda no máximo uma resposta por pergunta e tipo. A resposta geral continua em `perguntas.resposta` e nunca é apagada ao desativar um tipo.
- **Serviço (`servico_id`):** quem pode alterar o registo. Numa pergunta não decide onde ela aparece (isso são os temas): uma pergunta da Biblioteca pode aparecer num tema da Ação Social. Se o serviço for apagado, o registo fica sem responsável e só os administradores o alteram.
- **Versões:** o modelo `Pergunta` guarda uma cópia em `pergunta_versoes` ao criar e sempre que o texto da pergunta ou da resposta muda (mudar o slug, o responsável ou o estado de publicação não conta). Repor uma versão antiga cria uma versão nova com a nota "Reposição da versão N".

## Respostas por tipo de pessoa

> **Desativado na versão 0 (de testes), a pedido do Dr. Joaquim Pombo.** O código está comentado, não apagado: o seletor "Ver respostas para" no cabeçalho, a rota `POST /tipo-pessoa`, o menu e o bloco do backoffice, o parâmetro `tipo_pessoa` e o campo `respostas_por_tipo` da API, a pesquisa nessas respostas e os dados de exemplo. As tabelas e os modelos ficam, por isso não se perdem dados. No futuro fica ligado à conta de cada pessoa, juntamente com a gamificação (ver "Estrelas" em [Site público](#site-público)). Para reativar, procurar `VERSÃO 0` no projeto e descomentar cada bloco, exceto os marcados com `VERSÃO 0: gamificação` (os 4 testes desta funcionalidade estão marcados como ignorados com a mesma etiqueta). Enquanto estiver desativado, todos veem a resposta geral.

Uma pergunta pode ter uma resposta diferente para cada tipo de pessoa (Aluno, Docente, Funcionário ou outros), além da resposta geral.

- **Visitante não é um tipo.** A resposta geral da pergunta é a resposta de visitante. Aparece a quem não escolhe nada e serve de *fallback* quando o tipo escolhido não tem resposta própria. Por isso "Visitante" não existe na tabela `tipo_pessoas`.
- **Os tipos gerem-se no backoffice**, em **Conteúdo → Tipos de pessoa** (`/admin/tipo-pessoas`): nome, slug, ordem no seletor e ativo/inativo. Um tipo inativo deixa de aparecer no seletor do site.
- **Ao editar uma pergunta**, o bloco **"Respostas por tipo de pessoa"** permite adicionar uma resposta por tipo, com o mesmo editor de texto da resposta geral. Não é obrigatório ter nenhuma: sem respostas específicas, toda a gente vê a resposta geral.
- **No site**, o cabeçalho tem o seletor **"Ver respostas para"**, com "Visitante" como primeira opção. A escolha fica guardada na sessão e aplica-se a todas as páginas (tema, pergunta, pesquisa e JSON-LD). A mudança submete automaticamente; sem JavaScript existe o botão "Aplicar".
- **A pesquisa** encontra também palavras que só existem numa resposta específica, porque `resposta_texto` é preenchida nessas respostas.
- **Uma versão própria** da pergunta para outro serviço copia as respostas por tipo.
- **A API** aceita `?tipo_pessoa=<slug>`, devolve a resposta correspondente e inclui sempre o mapa `respostas_por_tipo` (ver [API JSON](#api-json)).

## Português e inglês

O site e a API existem em português (a língua principal) e em inglês. O inglês é **opcional em cada campo**: o que não estiver traduzido aparece em português.

- **Na base de dados**, cada texto traduzível tem uma coluna irmã com o sufixo `_en`: `nome_en`, `descricao_en`, `horario_en`, `pergunta_en`, `resposta_en` (e `resposta_texto_en`, preenchida automaticamente para a pesquisa). Os slugs (endereços) são os mesmos nas duas línguas.
- **No código**, os modelos usam o trait `App\Models\Concerns\Traduzivel`. Nas vistas e na API escreve-se `$servico->traduzir('nome')` em vez de `$servico->nome`: devolve o texto na língua atual ou, sem tradução, em português.
- **Escolher a língua:** `?lang=en` (ou `?lang=pt`) em qualquer endereço. No site, a escolha fica guardada na sessão (`App\Http\Middleware\DefinirIdioma`), e o cabeçalho tem o seletor **PT / EN**. Na API não há sessão: cada pedido indica `?lang=en`.
- **Textos fixos da interface** ("Esta resposta foi útil?", "Pesquisar"...) passam por `__()` nas vistas. Em português aparecem tal como estão escritos; a tradução inglesa está em `lang/en.json`. Ao acrescentar um texto novo numa vista, acrescenta-se também a linha em `lang/en.json`.
- **Resposta escolhida no site em inglês:** a do tipo de pessoa em inglês → a resposta geral em inglês → a do tipo em português → a geral em português. Quando a resposta aparece em português, o site mostra o aviso "This answer is not yet available in English" e marca o texto com `lang="pt-PT"` (para os leitores de ecrã o lerem com a pronúncia certa).
- **No backoffice**, cada formulário tem uma secção **"Inglês"** (opcional). A lista de perguntas tem a coluna **Inglês** e o filtro **"Sem tradução em inglês"**. A pré-visualização e o histórico de versões mostram também o texto em inglês. O backoffice continua sempre em português.
- **A pesquisa** procura nas duas línguas ao mesmo tempo, e o painel "Pesquisas sem resultados" mostra em que língua foi feita cada pesquisa.
- **Motores de busca:** cada página tem `<link rel="alternate" hreflang>` para as duas línguas e o `sitemap.xml` inclui também os endereços com `?lang=en`.
- **Desligar o inglês:** `FAQ_INGLES=false` no `.env` deixa o site e a API só em português e esconde a secção "Inglês" do backoffice, sem apagar as traduções.
- **Acrescentar outra língua** (por exemplo, espanhol): colunas `_es` numa migração, `'es'` em `config/faq.php`, campos na `SeccaoIngles` (ou numa secção igual) e um `lang/es.json`.

## Site público

O URL guarda o caminho por onde a pessoa chegou:

| Endereço | Página |
| --- | --- |
| `/` | serviços + pesquisa |
| `/pesquisa?q=` | pesquisa |
| `/{servico}` | categorias do serviço |
| `/{servico}/{categoria}` | temas da categoria |
| `/{servico}/{categoria}/{tema}` | perguntas do tema (acordeão) |
| `/{servico}/{categoria}/{tema}/{pergunta}` | página da pergunta, com o breadcrumb deste caminho |
| `/p/{pergunta}` | endereço canónico da pergunta |

- **Validação da cadeia:** a categoria tem de pertencer ao serviço, o tema à categoria e a pergunta ao tema, e tudo tem de estar ativo/publicado. Caso contrário, a página dá 404 (ver `FaqController`).
- A página da pergunta tem `<link rel="canonical">` para `/p/{pergunta}` e mostra **"Também aparece em"** com os outros caminhos.
- **Contactos do serviço** (email, telefone, horário e endereço da página, todos opcionais): aparecem na página do serviço e, na página da pergunta, a quem responde "Não" a "Esta resposta foi útil?". Numa página com caminho são os do serviço desse caminho; em `/p/{pergunta}` são os do serviço responsável. A API inclui-os no campo `contactos` de cada serviço. Preenchem-se no backoffice, ao editar o serviço.
- **"Atualizado em"** na página da pergunta (e `atualizado_em` na API) é a data da última versão do texto, por isso não muda ao alterar só o slug, a publicação ou a data de revisão.
- **"Esta resposta foi útil?"** grava sim/não em `avaliacoes`, sem contas e sem cookies de rastreio. A quem responde "Não" pergunta-se a seguir **o que se pode melhorar**: um motivo, uma sugestão escrita ou ambos, sempre opcionais. O "Não" fica gravado logo no primeiro passo, por isso conta mesmo que a pessoa não explique. O segundo passo usa um [URL assinado](https://laravel.com/docs/urls#signed-urls) que dura uma hora, para só quem respondeu poder completar a sua avaliação (ver `Avaliacao::urlParaCompletar()`). Os motivos estão em `app/Enums/MotivoAvaliacao.php`.
- **Estrelas (gamificação), desativadas na versão 0:** o código está comentado, não apagado, e volta quando houver contas, ligado à conta de cada pessoa, juntamente com as [respostas por tipo de pessoa](#respostas-por-tipo-de-pessoa). Para reativar, procurar `VERSÃO 0: gamificação` e descomentar cada bloco (`avaliacao.blade.php`, `avaliacao.js` e `site.css`); as traduções continuam em `lang/en.json`. Enquanto estiver desativado, quem avalia vê só o agradecimento e nada fica guardado no browser. Como funciona: com JavaScript, quem avalia respostas ganha estrelas (ao fim de 1, 3, 6 e 10 respostas diferentes) e vê uns confetes. Um "Não" conta tanto como um "Sim", para não influenciar a resposta. A contagem fica só no `localStorage` do browser, nunca é enviada para o servidor, e a pessoa pode apagá-la. Os nomes e as quantidades estão em `resources/views/components/avaliacao.blade.php`. Os confetes não aparecem a quem pediu menos movimento no sistema operativo.
- **Limites das avaliações:** há um limite de avaliações por minuto por IP (ver [Limites de pedidos](#limites-de-pedidos)).
- **Pesquisa** na pergunta e na resposta (sem HTML). Os resultados aparecem enquanto se escreve. Cada pesquisa fica registada em `pesquisas` com o número de resultados, mas enquanto se escreve só é registada quando a pessoa pára 1,5 s (para não guardar "pro", "propi"…).
- **"Ver respostas para"** no cabeçalho: escolhe o tipo de pessoa e troca a resposta mostrada em todas as páginas. "Visitante" é a opção inicial; um tipo sem resposta própria mostra a resposta geral. Ver [Respostas por tipo de pessoa](#respostas-por-tipo-de-pessoa).
- **schema.org FAQPage** (JSON-LD) nas páginas de tema e de pergunta, com a resposta do tipo escolhido.
- **`/sitemap.xml` e `/robots.txt`** são gerados pelo `SitemapController`: o mapa tem os serviços, categorias e temas ativos e as perguntas publicadas (estas só pelo URL canónico `/p/{pergunta}`). O endereço usado é o do pedido, por isso `APP_URL` não precisa de ser alterado para isto. Não deve existir um `public/robots.txt`, porque o servidor web serviria esse ficheiro em vez da rota.
- **Sem JavaScript tudo funciona:** a pesquisa envia o formulário e o "foi útil?" recarrega a página.
- **Acessibilidade:** ligação "Saltar para o conteúdo", foco visível, acordeão com `<details>` (funciona com teclado), número de resultados anunciado aos leitores de ecrã e contraste AA.

**Slugs reservados:** como `/{servico}` ocupa o primeiro nível do endereço, um serviço não pode ter o slug `admin`, `api`, `p`, `pesquisa`, `up`, `livewire`, `storage`, `css`, `js`, `fonts`, `filament`, `docs`, `sitemap.xml` ou `robots.txt`. O backoffice recusa estes slugs (lista em `Servico::SLUGS_RESERVADOS`). Se se criar uma nova rota de primeiro nível em `routes/web.php`, é preciso acrescentá-la a essa lista.

## Backoffice

Em `/admin` (Filament).

- **Serviços, Categorias, Temas e Perguntas:** criar, editar, ativar/desativar e publicar/despublicar (diretamente na lista).
- **Organização:** na página de um serviço criam-se e ordenam-se as suas categorias; na de uma categoria, os seus temas; na de um tema, escolhem-se as perguntas, que podem ser de qualquer serviço (**"Adicionar pergunta"**). Também se podem escolher a partir do outro lado: na pergunta os temas, no tema as categorias.
- **Copiar de outro serviço:** na página de um serviço, **"Copiar categoria de outro serviço"**; na de uma categoria, **"Copiar tema de outro serviço"**. Serve de ponto de partida: fica uma cópia independente, com as mesmas perguntas (que não são copiadas). O código está em `copiarPara()`, nos modelos `Categoria` e `Tema`.
- **Ordenar:** dentro de um serviço, categoria ou tema, na tabela do fundo da página de edição, botão **"Reordenar registos"**. Arrasta-se ou usam-se as setas do teclado. A lista de serviços também se reordena.
- **Tipos de pessoa** (em **Conteúdo → Tipos de pessoa**): criar, editar, desativar e ordenar os tipos usados no seletor do site.
- **Resposta** com editor de texto rico (negrito, itálico, ligações, títulos, listas), na resposta geral e em cada resposta por tipo.
- **Respostas por tipo de pessoa:** ao editar uma pergunta, "Adicionar tipo de pessoa" cria uma resposta específica; cada tipo só pode aparecer uma vez. Sem respostas específicas, a resposta geral serve todos. Ver [Respostas por tipo de pessoa](#respostas-por-tipo-de-pessoa).
- **Pré-visualizar** a pergunta tal como está escrita, mesmo antes de gravar, e **Ver no site** quando está publicada.
- **Painel de Controlo:** pesquisas sem resultados, perguntas mais e menos úteis, sugestões para melhorar respostas, perguntas sem tema e respostas a rever.
- **Sugestões para melhorar respostas:** o motivo e o texto deixados por quem respondeu "Não". Cada editor vê só as das perguntas do seu serviço. Depois de corrigir a resposta, "Marcar como tratada" tira a sugestão da lista (não a apaga).
- **Data de revisão:** ao editar uma pergunta, o campo opcional **"Rever até"** indica até quando a resposta deve ser revista. O widget "Respostas a rever" mostra as que têm essa data já passada ou nos próximos 30 dias; cada editor vê só as do seu serviço.
- **Papéis:** o **administrador** gere tudo, incluindo utilizadores e serviços. O **editor** gere só o conteúdo e não vê o menu Utilizadores.
- **Editores por serviço:** o administrador atribui a cada editor um ou mais serviços (em Utilizadores). O editor:
  - só vê e altera os seus serviços e as categorias e os temas deles (não cria, apaga nem reordena serviços);
  - vê as perguntas do seu serviço e as de outros que usa nos seus temas. Estas aparecem com **"De outro serviço"** por baixo do responsável: não as altera nem publica/despublica, mas carregar na linha mostra a resposta;
  - pode usar qualquer pergunta nos seus temas: em "Adicionar pergunta" aparecem todas, com o serviço responsável entre parênteses.
- **No meu serviço:** na lista de Perguntas, as de outro serviço têm este botão, com o que o editor pode fazer sem mudar nada no outro:
  - **Ver resposta**;
  - **Criar versão própria:** uma cópia da pergunta e da resposta, para alterar (ver abaixo);
  - **Retirar do meu serviço:** tira a pergunta dos temas do seu serviço. Para a voltar a pôr, usa-se "Adicionar pergunta" no tema.
- **Perguntas parecidas:** ao criar uma pergunta, depois de escrever o texto aparece "Já existe uma pergunta parecida?" com as perguntas mais semelhantes de qualquer serviço (com o responsável, a percentagem e o início da resposta). Se uma delas for a mesma, escolhe-se e indica-se em que temas seus deve aparecer: não se cria uma pergunta nova, liga-se a existente, e a resposta continua a ser mantida pelo serviço responsável. Se a pergunta escolhida não tiver responsável, passa a ser do serviço do primeiro tema escolhido. Se não for, fica "Não, é uma pergunta nova". A comparação está em `App\Services\PerguntasSemelhantes`: compara as palavras da pergunta sem acentos, sem palavras vazias ("como", "posso"…) e pelas 5 primeiras letras (para "renovo" e "renovar" contarem como iguais). O limiar está em `PerguntasSemelhantes::LIMIAR`.
- **Importar CSV:** na lista de Perguntas, o botão **"Importar CSV"** cria várias perguntas de uma vez. Ver [Importar perguntas de um CSV](#importar-perguntas-de-um-csv).
- **Versão própria (ramo de uma pergunta):** se um serviço usa uma pergunta de outro e quer uma resposta diferente, carrega em **"Criar versão própria"** no botão "No meu serviço" da lista de Perguntas ou na tabela "Perguntas deste tema" de um tema seu (se o editor tiver vários serviços a usá-la, escolhe para qual é a cópia). A ação está em `App\Filament\Resources\Perguntas\Actions\CriarVersaoPropriaAction`. Fica uma cópia, do seu serviço, no lugar da original (na mesma posição) nos temas desse serviço. A original não muda para os outros. A cópia guarda de onde veio (`origem_id`) e a versão da original em que as duas eram iguais (`origem_versao`, a base comum). Na página de edição da cópia, o menu **"Versão própria"** permite:
  - **Comparar com a original:** a base comum, a original agora e a cópia, lado a lado;
  - **Trazer o texto da original** ou **Manter o meu texto**, quando a original mudou (o aviso no topo da página diz quando);
  - **Voltar a usar a original:** nos temas onde a cópia aparece volta a aparecer a original, e a cópia fica por publicar e sem temas, com o seu histórico.

  Ainda falta decidir com o Dr. Joaquim Pombo se esta funcionalidade fica, porque reintroduz respostas duplicadas. Com `FAQ_VERSAO_PROPRIA=false` no `.env` desaparecem do backoffice a ação de criar e o menu "Versão própria". As cópias que já existam continuam a aparecer no site como perguntas normais.
- **Histórico de versões:** ao editar uma pergunta, a tabela "Histórico de versões" mostra cada versão (autor, data e nota), permite **Ver** o texto dessa versão e **Repor** uma versão antiga.

### Importar perguntas de um CSV

Cada linha do ficheiro tem uma pergunta, a resposta e o tema. O serviço e a categoria vêm do tema. Por exemplo:

```
Pergunta;Resposta;Tema
Como renovo um empréstimo?;Resposta de exemplo: no portal da biblioteca.;Empréstimos
```

Depois de escolher o ficheiro, a janela mostra as colunas detetadas e o que vai acontecer a cada linha. Nada é gravado até carregar em **"Importar"**.

- **Colunas:** são reconhecidas pelos títulos da primeira linha ("Pergunta", "Resposta", "Tema", "Serviço" e parecidos), por qualquer ordem. Sem títulos, são reconhecidas pelo conteúdo: os temas são os nomes que existem no FAQ, as perguntas acabam em "?" e as respostas são o texto mais comprido. As outras colunas não são usadas. Se faltar uma das três, a janela diz qual e não se importa nada.
- **Coluna "Serviço":** opcional. Só é precisa quando dois serviços têm temas com o mesmo nome; sem ela, essas linhas ficam com um aviso.
- **Linhas com problemas** (falta a pergunta, a resposta ou o tema, o tema não existe, o tema é de um serviço que o editor não gere...): aparecem com a explicação e não são importadas. As outras são. Não se criam temas.
- **Perguntas novas** ficam como rascunho, no fim do tema, com o serviço do tema como responsável.
- **Perguntas que já existem** (o mesmo texto, sem contar maiúsculas, acentos e pontuação) não são repetidas: passam a aparecer também no tema e a resposta atual não muda. Se já estiverem publicadas, aparecem logo no site nesse tema.
- **A mesma pergunta em vários temas:** repete-se a linha com cada tema. Fica uma só pergunta.
- **Formato:** separado por ponto e vírgula, vírgula, tabulação ou "|", em UTF-8, UTF-16 ou Windows-1252 (o do Excel em português). Uma resposta com o separador ou com mudanças de linha tem de estar entre aspas, como o Excel faz. O máximo é de 1000 perguntas e 2 MB por ficheiro.
- **Respostas:** o texto simples passa a parágrafos. Também pode vir em HTML; o que for perigoso é retirado.

O código está em `App\Services\ImportarPerguntas`. Não usa o `ImportAction` do Filament, porque este obriga a ter uma fila de trabalhos a correr no servidor e não mostra o que vai acontecer antes de gravar.

## API JSON

Pública, com o prefixo `/api`. É de leitura, exceto para receber o feedback às respostas. Só devolve conteúdo ativo/publicado. Tem um limite de pedidos por minuto por IP (ver [Limites de pedidos](#limites-de-pedidos)). As respostas vêm dentro de `data`, como é habitual nas API Resources do Laravel.

| Pedido | Devolve |
| --- | --- |
| `GET /api/servicos` | serviços ativos, pela ordem da página inicial |
| `GET /api/servicos/{servico}` | árvore completa do serviço: categorias → temas → perguntas, pela ordem definida no backoffice |
| `GET /api/perguntas/{pergunta}` | pergunta, resposta e todos os caminhos onde aparece |
| `GET /api/pesquisa?q={termo}` | perguntas com todas as palavras do termo (mínimo 2 caracteres, máximo 20 resultados). Aceita `&servico={slug}` para limitar a pesquisa a um serviço e `&tipo_pessoa={slug}` para escolher a resposta |
| `GET /api/avaliacoes/motivos` | motivos que se podem escolher quando uma resposta não foi útil |
| `POST /api/perguntas/{pergunta}/avaliacoes` | recebe o feedback: se a resposta foi útil e, se não foi, o motivo e a sugestão (opcionais) |
| `PATCH /api/avaliacoes/{avaliacao}` | junta o motivo e a sugestão num segundo passo, com o endereço assinado recebido em `completar_url` |

Os identificadores são os **slugs**. Um slug que não exista, ou que esteja inativo, dá 404 com `{"message": "..."}`. A exceção é `tipo_pessoa`: um slug desconhecido ou inativo simplesmente cai na resposta geral.

### Documentação interativa (OpenAPI / Swagger)

Em **<http://localhost:8000/docs/api>** há uma página com todos os pedidos, os parâmetros e o formato das respostas, e um botão **"Send API Request"** para os experimentar ali mesmo. A especificação **OpenAPI 3.1** (o formato do Swagger) está em `/docs/api.json` e pode ser importada no Postman, Insomnia ou Swagger Editor.

É gerada automaticamente a partir do código pelo pacote [Scramble](https://scramble.dedoc.co): lê as rotas de `routes/api.php`, os controladores e as API Resources, por isso **não há um ficheiro de documentação para manter à mão**. Para mudar o que aparece:

- **Título e descrição de cada pedido:** o comentário PHPDoc do método do controlador (a 1.ª linha é o título, o resto é a descrição).
- **Grupos** (Serviços, Perguntas, Pesquisa): atributo `#[Group]` no controlador.
- **Parâmetros:** atributos `#[PathParameter]` e `#[QueryParameter]` no método.
- **Campos da resposta:** deduzidos do `toArray()` de cada API Resource; os comentários por cima de um campo aparecem como descrição.
- **Título, versão e texto da página inicial:** `config/scramble.php`.

A documentação está aberta a todos, porque a API também é pública (ver `middleware` em `config/scramble.php`). As rotas `/docs/api` e `/docs/api.json` estão no topo de `routes/web.php` para não serem apanhadas por `/{servico}/{categoria}`. Para confirmar que a documentação reconhece todos os pedidos: `php artisan scramble:analyze`.

Exemplo, `GET /api/perguntas/como-renovo-um-emprestimo`:

```json
{
  "data": {
    "slug": "como-renovo-um-emprestimo",
    "pergunta": "Como renovo um empréstimo?",
    "resposta": "<p><strong>Resposta de exemplo:</strong> ...</p>",
    "resposta_texto": "Resposta de exemplo: ...",
    "respostas_por_tipo": {
      "aluno": {
        "resposta": "<p>Resposta para alunos.</p>",
        "resposta_texto": "Resposta para alunos."
      }
    },
    "url": "http://localhost:8000/p/como-renovo-um-emprestimo",
    "caminhos": [
      {
        "servico": { "slug": "biblioteca", "nome": "Biblioteca" },
        "categoria": { "slug": "emprestimos", "nome": "Empréstimos" },
        "tema": { "slug": "requisicao-e-renovacao", "nome": "Requisição e renovação" },
        "url": "http://localhost:8000/biblioteca/emprestimos/requisicao-e-renovacao/como-renovo-um-emprestimo"
      }
    ]
  }
}
```

Notas para quem integrar:

- **`resposta`** é HTML já limpo (sem scripts nem atributos de eventos) e pode ser inserido diretamente. **`resposta_texto`** é a mesma resposta sem HTML.
- **Escolher o tipo de pessoa:** `GET /api/perguntas/{pergunta}`, `GET /api/servicos/{servico}` e `GET /api/pesquisa` aceitam `&tipo_pessoa={slug}` (por exemplo `&tipo_pessoa=aluno`). Nesse caso `resposta` e `resposta_texto` vêm da resposta desse tipo; sem o parâmetro, ou quando o tipo não tem resposta própria, vem a resposta geral (a de visitante).
- **`respostas_por_tipo`** é um mapa com todas as respostas específicas disponíveis, indexado pelo slug do tipo. Serve para um site cliente montar o seu próprio seletor; o mapa não muda com o parâmetro `tipo_pessoa`.
- **Inglês:** todos os pedidos aceitam `&lang=en`. Os nomes, descrições, perguntas e respostas vêm em inglês quando estão traduzidos e em português quando não estão. Cada pergunta tem o campo **`idioma`** (`en` ou `pt`), com a língua em que a resposta veio, e os campos `url` levam `?lang=en` para abrirem o site em inglês. Sem `lang`, tudo vem em português.
- Na árvore, cada categoria, tema e pergunta tem um campo **`ordem`**: a posição dentro do pai.
- **Filtrar a pesquisa por serviço:** `GET /api/pesquisa?q=...&servico=biblioteca` só devolve perguntas que aparecem nesse serviço (num tema ativo de uma categoria ativa do serviço). Sem `servico`, ou com o valor vazio, a pesquisa é global. Um slug desconhecido ou de um serviço inativo dá 404.
- **Registo de pesquisas:** `GET /api/pesquisa` **só regista** a pesquisa nas estatísticas com `&registar=1`. Num widget com pesquisa enquanto se escreve, deve enviar-se `registar=1` só quando a pessoa submete ou pára de escrever.
- **Enviar feedback:** `POST /api/perguntas/{pergunta}/avaliacoes` com `{"util": true}` ou `{"util": false}`. Com `false`, pode ir logo também o `motivo` (um dos valores de `GET /api/avaliacoes/motivos`) e o `comentario` (até 500 caracteres):

  ```json
  { "util": false, "motivo": "incompleta", "comentario": "Faltam os prazos." }
  ```

  Para perguntar em dois passos, como no site, envia-se primeiro só `{"util": false}`. A resposta (201) traz o endereço para enviar o resto com `PATCH`, durante uma hora:

  ```json
  {
      "data": {
          "util": false,
          "motivo": null,
          "comentario": null,
          "mensagem": "Obrigado. A sua opinião ajuda-nos a melhorar esta resposta.",
          "completar_url": "http://localhost:8000/api/avaliacoes/12?expires=...&signature=..."
      }
  }
  ```

  O `completar_url` usa-se tal como vem: está assinado e, alterado ou fora do prazo, dá 403. `mensagem` é o agradecimento pronto a mostrar, na língua de `?lang=`. É anónimo: o formulário deve avisar para não se escreverem dados pessoais.
- **CORS:** os sites que podem chamar a API a partir do browser configuram-se no `.env`, separados por vírgulas:

  ```
  CORS_ALLOWED_ORIGINS=https://www.ipt.pt,https://portal.ipt.pt
  ```

  Sem esta variável, a API aceita qualquer site só com `APP_ENV=local`. Em produção, sem a variável, **não aceita nenhum site externo** (os pedidos feitos a partir de um servidor não são afetados, porque o CORS só existe nos browsers). O valor `*` aceita qualquer site em qualquer ambiente.

### Limites de pedidos

Na rede do IPT muitas pessoas saem para a Internet com o mesmo IP e, se o site do IPT chamar a API a partir do servidor, todos os pedidos vêm de um só IP. Por isso os limites são altos e configuram-se no `.env`:

| Variável | Por omissão | O que faz |
| --- | --- | --- |
| `API_LIMITE_POR_MINUTO` | 600 | Pedidos à API por minuto e por IP |
| `AVALIACOES_LIMITE_POR_MINUTO` | 60 | Respostas a "Esta resposta foi útil?" por minuto e por IP, no site e na API. As sugestões do segundo passo têm uma contagem à parte, com o mesmo valor |
| `API_IPS_SEM_LIMITE` | vazio | IPs ou redes que usam a API e enviam feedback sem limite, separados por vírgulas (por exemplo, `193.137.0.10,10.0.0.0/24`) |

Quem passa o limite recebe o erro `429 Too Many Requests`.

**Atenção:** se a aplicação ficar atrás de um *reverse proxy* ou balanceador, o Laravel vê o IP do proxy em todos os pedidos, a menos que se configure `trustProxies` em `bootstrap/app.php`. Sem isso, os limites são partilhados por toda a gente, e pôr o IP do proxy nesta lista tira o limite a todos.

## Testes

```bash
php artisan test
```

Cobrem, entre outros: a validação da cadeia de URLs, a ordem, as categorias e os temas de cada serviço (incluindo a migração que os separou), a pesquisa e o seu registo, a API (incluindo `tipo_pessoa`), as respostas por tipo de pessoa no site, no backoffice e na API, a versão em inglês (`IdiomaTest`), o "foi útil?" e as sugestões (no site, na API e no painel), o JSON-LD, as permissões do backoffice (incluindo por serviço), o histórico de versões, as versões próprias, as perguntas parecidas, a importação de CSV, o painel e o conteúdo de exemplo.

Os testes correm numa base **SQLite em memória** (ver `phpunit.xml`): são rápidos e não tocam no MySQL. **Atenção:** o SQLite não se comporta exatamente como o MySQL:

- não ignora acentos na pesquisa;
- aceita consultas `GROUP BY` que o MySQL recusa.

Antes de uma alteração importante, convém confirmar também no browser contra o MySQL.

Estilo do código (formatador oficial do Laravel):

```bash
vendor/bin/pint
```

## Pôr em produção

Resumo dos passos específicos deste projeto. O resto segue o [guia de deployment do Laravel](https://laravel.com/docs/13.x/deployment).

1. No `.env` de produção:

   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://<endereço-real>
   CORS_ALLOWED_ORIGINS=https://www.ipt.pt
   ```

2. Instalar e preparar:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan optimize
   ```

   **Não correr os seeders em produção.** Em produção eles não criam nada, mas também não são precisos.

3. O servidor web deve apontar para a pasta `public/`.

4. Criar o primeiro administrador. O comando do Filament cria o utilizador com o papel **editor**, por isso é preciso promovê-lo:

   ```bash
   php artisan make:filament-user
   php artisan tinker --execute="App\Models\User::where('email', 'email@ipt.pt')->update(['papel' => 'admin']);"
   ```

   A partir daí, os outros utilizadores criam-se no backoffice, em **Administração → Utilizadores**.

5. Ativar as tarefas agendadas. O Laravel tem um agendador próprio (`routes/console.php`), mas é preciso que o cron do servidor o chame a cada minuto:

   ```
   * * * * * cd /caminho/para/o/projeto && php artisan schedule:run >> /dev/null 2>&1
   ```

   Há duas tarefas agendadas, que correm todos os dias. A primeira é o `model:prune`, que **apaga as pesquisas com mais de 12 meses**, porque os termos pesquisados podem ter dados pessoais (nomes, números de aluno). O prazo muda-se com `PESQUISAS_MESES_A_GUARDAR` no `.env`. A segunda apaga o **texto das sugestões** com mais de 12 meses (`COMENTARIOS_MESES_A_GUARDAR`), pela mesma razão; o sim/não e o motivo ficam, para as estatísticas. Sem este cron, nada disto é apagado. Para confirmar o que está agendado: `php artisan schedule:list`.

## Personalizar o aspeto

- **Site público:** as cores e o tipo de letra são variáveis no topo de `public/css/site.css` (`--cor-primaria`, etc.). As cores atuais são provisórias, à espera do guia de identidade visual do IPT. Ao mudá-las, convém manter o contraste mínimo de 4,5:1. O seletor "Ver respostas para" está nas classes `.tipo-pessoa` do mesmo ficheiro.
- **Backoffice:** nome e cor em `app/Providers/Filament/AdminPanelProvider.php`.
- **Textos do site:** estão nas vistas Blade em `resources/views/`; a versão inglesa está em `lang/en.json`.

## Decisões e limitações conhecidas

- **Sem compilação de CSS/JS:** quem mantiver o site não precisa de Node nem de npm. Se o site crescer muito, pode passar-se para o Vite (que vem com o Laravel).
- **Pesquisa com `LIKE`:** procura o texto tal como está escrito. No MySQL ignora maiúsculas e acentos ("acao" encontra "ação"), mas "propinas" não encontra "propina" (singular). Para algo mais tolerante, o passo seguinte seria um índice `FULLTEXT` do MySQL ou um motor de pesquisa (por exemplo, Laravel Scout).
- **Perguntas parecidas sem serviços externos:** a comparação é feita em PHP, palavra a palavra, contra todas as perguntas. É instantânea com algumas centenas de perguntas e não envia texto para fora. Não percebe sinónimos ("propina" e "mensalidade"); para isso seria preciso um modelo de linguagem (embeddings).
- **Visitante é o padrão, não um tipo:** a resposta geral não é duplicada como resposta específica. Assim, criar, desativar ou apagar tipos não muda o que quem não escolhe nada vê, e um tipo sem resposta própria usa sempre a resposta geral.
- **Só as perguntas são partilhadas** (decisão do Daniel, 15 dez 2026, a confirmar com o Dr. Joaquim Pombo). Antes, uma categoria ou um tema podiam ser de vários serviços, mas nenhum o podia reorganizar sem mudar os outros. A migração `2026_12_15_100000` separou o que estava partilhado: cada serviço ficou com a sua cópia, nos mesmos endereços. Em contrapartida, um tema novo num serviço não aparece nos outros.
- **Só o serviço responsável altera uma pergunta partilhada:** se a Ação Social usa uma pergunta da Biblioteca e quer outra resposta, cria uma versão própria.
- **Versões próprias são perguntas normais:** cada uma tem a sua página no site, o seu responsável e o seu histórico, por isso o site, a API e a pesquisa não precisaram de mudar. A comparação mostra os textos lado a lado, sem marcar as palavras alteradas.
- **Juntar perguntas repetidas** escritas à parte por serviços diferentes (sem serem versão própria uma da outra) ainda não existe. "Voltar a usar a original" já faz isto para as versões próprias.
- **Sem Sanctum:** a API é pública e sem contas (só lê conteúdo e recebe feedback anónimo), por isso o `routes/api.php` foi registado à mão em `bootstrap/app.php`, sem o `php artisan install:api` (que instala o Sanctum).
- **Cookies:** o site público usa só os cookies técnicos do Laravel (sessão e proteção CSRF dos formulários). Não há cookies de rastreio.
- **Inglês em colunas `_en`, sem pacotes:** mais simples de ler e de consultar no MySQL Workbench do que colunas JSON (por exemplo, o pacote spatie/laravel-translatable), e não muda as colunas portuguesas que já existiam. A contrapartida é uma migração por cada língua nova.
- **A língua vai no `?lang=`, não no caminho** (`/en/...`): as rotas e os slugs ficam iguais e a validação da cadeia de URLs não muda. Os slugs ficam em português também no site em inglês.
- **Mensagens de commit:** formato [Conventional Commits](https://www.conventionalcommits.org/), em inglês.

### Questões em aberto

- Que serviços entram na primeira versão, e se há perguntas reais para usar.
- A plataforma do site do IPT e a forma de integração (página própria, widget ou CMS).
- As versões de PHP e MySQL no servidor do CIS (o Laravel 13 exige **PHP 8.3+**).
- Onde alojar a prova de conceito.
- O login dos editores: contas próprias ou conta do IPT (LDAP/SSO).
- O guia de identidade visual do IPT.
