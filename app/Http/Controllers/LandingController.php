<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Display the public OpenFloat landing page.
     */
    public function __invoke(): View
    {
        return view("pages.landing");
    }
}
