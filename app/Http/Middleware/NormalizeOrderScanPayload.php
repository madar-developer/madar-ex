<?php

namespace App\Http\Middleware;

use App\Support\OrderScanCode;
use Closure;
use Illuminate\Http\Request;

class NormalizeOrderScanPayload
{
    public function handle(Request $request, Closure $next)
    {
        $routeId = $request->route('id');
        if (is_string($routeId) && $routeId !== '') {
            $request->route()->setParameter('id', OrderScanCode::identifier($routeId));
        }

        $merge = [];

        if ($request->exists('order_id')) {
            $merge['order_id'] = OrderScanCode::identifier($request->input('order_id'));
        }

        if ($request->exists('order_ids')) {
            $merge['order_ids'] = OrderScanCode::identifiers((array) $request->input('order_ids'));
        }

        if ($request->exists('serial')) {
            $merge['serial'] = OrderScanCode::identifier($request->input('serial'));
        }

        if ($merge !== []) {
            $request->merge($merge);
        }

        return $next($request);
    }
}
