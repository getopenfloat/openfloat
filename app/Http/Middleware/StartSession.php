<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;

// back() should never land on an /api/ fragment or stream. EventSource can't send the AJAX header, so go by path.
class StartSession extends BaseStartSession
{
    protected function storeCurrentUrl(Request $request, $session)
    {
        if (! $request->is('api/*')) {
            parent::storeCurrentUrl($request, $session);
        }
    }
}
