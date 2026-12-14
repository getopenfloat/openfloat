<?php

namespace App\Http\Middleware;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;
use Illuminate\Session\SessionManager;

class StartSession extends BaseStartSession
{
    public function __construct(SessionManager $manager, CacheFactory $cache)
    {
        parent::__construct($manager, fn () => $cache);
    }

    // back() should never land on a fragment or stream. EventSource can't send the AJAX header, so go by path.
    protected function storeCurrentUrl(Request $request, $session)
    {
        if (! $request->is('fragments/*')) {
            parent::storeCurrentUrl($request, $session);
        }
    }
}
