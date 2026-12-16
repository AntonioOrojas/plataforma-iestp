<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Base;

/**
 * CSRF por token en formulario (_token). No se emite la cookie XSRF-TOKEN legible por JS:
 * la plataforma no usa peticiones AJAX con cabecera X-XSRF-TOKEN, y así todas las cookies son HttpOnly.
 */
class PreventRequestForgery extends Base
{
    protected $addHttpCookie = false;
}
