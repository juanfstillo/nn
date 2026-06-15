<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * El token de Sanctum es una credencial random; va plano en la cookie
     * HttpOnly (no se encripta) para que el middleware lo lea tal cual.
     *
     * @var array<int, string>
     */
    protected $except = ['auth_token'];
}
