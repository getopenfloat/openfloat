<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class DesignSystemController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.design-system', [
            'icons' => collect(File::glob(resource_path('views/components/icons/*.blade.php')))
                ->map(fn (string $path) => basename($path, '.blade.php')),
            'listing' => Listing::activeForMarket()
                ->with(['leadingBid', ...Listing::ITEM_RELATIONS])
                ->oldest('deadline')
                ->first(),
        ]);
    }
}
