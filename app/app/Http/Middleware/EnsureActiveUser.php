<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        // Releia a conta: uma sessão válida pode ter sido inativada em outra requisição.
        if (! Filament::auth()->user()?->refresh()?->is_active) {
            Filament::auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403, 'A conta está inativa.');
        }

        return $next($request);
    }
}
