<?php

namespace App\Http\Middleware;

use App\Services\CartService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateCartBeforeCheckout
{
    public function __construct(protected CartService $cartService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $cart = $this->cartService->getCart();

        // 1) السلة غير قابلة للتعديل
        if ($cart->status !== 'active') {
            return redirect()->route('cart.index')
                ->with('error', 'سلتك في حالة غير قابلة للتعديل');
        }

      

       

        return $next($request);
    }
}