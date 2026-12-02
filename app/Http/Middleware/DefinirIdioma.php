<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Escolhe a língua do pedido (português ou inglês).
 *
 * - ?lang=en no endereço muda a língua. No site fica guardada na sessão, para as
 *   páginas seguintes continuarem em inglês sem repetir o parâmetro.
 * - Sem parâmetro, o site usa a língua guardada na sessão; a API, que não tem sessão,
 *   usa sempre a língua principal.
 *
 * Os textos fixos da interface estão em lang/en.json (o português é a própria chave).
 */
class DefinirIdioma
{
    public function handle(Request $request, Closure $next): Response
    {
        $idiomas = config('faq.idiomas');
        $pedido = $request->query('lang');
        $temSessao = $request->hasSession();

        $idioma = match (true) {
            is_string($pedido) && in_array($pedido, $idiomas, true) => $pedido,
            $temSessao && in_array($request->session()->get('faq_idioma'), $idiomas, true) => $request->session()->get('faq_idioma'),
            default => $idiomas[0],
        };

        if ($temSessao && is_string($pedido)) {
            $request->session()->put('faq_idioma', $idioma);
        }

        app()->setLocale($idioma);

        return $next($request);
    }
}
