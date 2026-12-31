<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RetailDesktop
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('business.retail_only')) {
            return $next($request);
        }
        abort_if($request->is('tienda/*', 'mi-cuenta', 'mis-pedidos', 'register', 'registro', 'gestion/*/offline*', 'gestion/*/configurar*', 'gestion/*/diseno*', 'gestion/*/vista-previa*'), 404);
        if ($request->path() === '/') {
            return redirect($request->user() ? '/dashboard' : '/login');
        }
        if ($request->is('dashboard') && $request->user()) {
            $membership = DB::table('memberships')->join('tenants', 'tenants.id', '=', 'memberships.tenant_id')->where('memberships.user_id', $request->user()->id)->where('tenants.active', true)->orderBy('tenants.name')->first(['tenants.slug', 'memberships.role']);
            if ($membership) {
                $section = match ($membership->role) {
                    'catalog' => '', 'warehouse' => '/operacion/inventario', default => '/operacion/pos',
                };

                return redirect('/gestion/'.$membership->slug.$section);
            }
        }

        return $next($request);
    }
}
