<?php

namespace App\Providers;

// use App\Models\TipoPessoa; // VERSÃO 0
use Dedoc\Scramble\Scramble;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\IpUtils;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // As rotas da documentação da API (/docs/api) são registadas em routes/web.php,
        // antes das rotas com caminho, que de outra forma as tapavam.
        Scramble::ignoreDefaultRoutes();

        // Em Windows, o «php artisan serve» não diz ao servidor onde fica a pasta temporária. Sem isto,
        // o PHP tenta usar C:\Windows e falha o envio de ficheiros (por exemplo, «Importar CSV»).
        array_push(ServeCommand::$passthroughVariables, 'TMP', 'TEMP');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Limites de pedidos com nome, usados nas rotas com o middleware throttle:api e
        // throttle:avaliacoes. Os valores estão em config/faq.php.
        $semLimite = fn (Request $request): bool => IpUtils::checkIp((string) $request->ip(), config('faq.limites.api_ips_sem_limite'));

        RateLimiter::for('api', fn (Request $request): Limit => $semLimite($request)
            ? Limit::none()
            : Limit::perMinute(config('faq.limites.api_por_minuto'))->by($request->ip()));

        // O método (POST ou PATCH) entra na chave, para o segundo passo (o motivo e a
        // sugestão) não gastar o limite das avaliações.
        RateLimiter::for('avaliacoes', fn (Request $request): Limit => $semLimite($request)
            ? Limit::none()
            : Limit::perMinute(config('faq.limites.avaliacoes_por_minuto'))->by($request->method().'|'.$request->ip()));

        // Datas no backoffice no formato português (29/10/2026 18:24) em vez do americano.
        Table::configureUsing(fn (Table $table) => $table
            ->defaultDateDisplayFormat('d/m/Y')
            ->defaultDateTimeDisplayFormat('d/m/Y H:i'));

        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultDateDisplayFormat('d/m/Y')
            ->defaultDateTimeDisplayFormat('d/m/Y H:i'));

        // VERSÃO 0: respostas por tipo de pessoa desativadas a pedido do Dr. Joaquim Pombo.
        // Para reativar, descomentar este bloco (e o «use» lá em cima) e apagar o de baixo.
        //
        // // Sem escolha, a resposta é a geral (a de visitante). Um tipo sem resposta
        // // própria também cai nessa resposta base.
        // View::composer(['faq.*', 'components.layout'], function (ViewContract $view): void {
        //     $tipos = TipoPessoa::ativas()->orderBy('ordem')->orderBy('nome')->get();
        //     $id = session('faq_tipo_pessoa');
        //
        //     $view->with([
        //         'tiposPessoa' => $tipos,
        //         'tipoPessoa' => $id ? $tipos->firstWhere('id', $id) : null,
        //     ]);
        // });

        // Enquanto estiver desativado, todas as páginas mostram a resposta geral.
        View::composer(['faq.*', 'components.layout'], fn (ViewContract $view) => $view->with([
            'tiposPessoa' => collect(),
            'tipoPessoa' => null,
        ]));
    }
}
