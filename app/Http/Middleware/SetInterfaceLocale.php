<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetInterfaceLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $defaultLocale = App::getLocale();
        App::setLocale($request->session()->get('interface_locale', $defaultLocale));

        try {
            return $next($request);
        } finally {
            App::setLocale($defaultLocale);
        }
    }
}
