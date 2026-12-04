<?php

namespace App\Http\Middleware;

use App\Services\CartService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SynchronizeCustomerCart
{
    public function handle(Request $request, Closure $next): Response
    {
        app(CartService::class)->synchronizeCustomerCart($request);

        return $next($request);
    }
}
