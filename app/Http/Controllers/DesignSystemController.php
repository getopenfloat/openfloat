<?php

namespace App\Http\Controllers;

use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Enums\SpecialVariant;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemInstance;
use App\Models\ItemSnapshot;
use App\Models\ItemVariant;
use App\Models\Listing;
use App\Models\Rarity;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class DesignSystemController extends Controller
{
    public function __invoke(): View
    {
        $icons = collect(File::glob(resource_path('views/components/icons/*.blade.php')))
            ->map(fn (string $path) => basename($path, '.blade.php'));

        $auction = new Listing(['kind' => ListingKind::Auction, 'price' => 80, 'deadline' => now()->addMinutes(85)]);
        $auction->state = ListingState::Active;
        $auction->setRelation('leadingBid', null);

        return view('pages.design-system', [
            'icons' => $icons,
            'listing' => $this->sampleListing(),
            'auction' => $auction,
            'auctionId' => Listing::activeForMarket()->where('kind', ListingKind::Auction)->oldest('deadline')->value('id'),
        ]);
    }

    // Keep the example reproducible even when the marketplace is empty.
    private function sampleListing(): Listing
    {
        $item = new Item([
            'name' => 'AK-47 | Case Hardened',
            'image' => asset('images/skin-guide/case-hardened-661.webp'),
            'min_float' => 0,
            'max_float' => 1,
        ]);
        $item->setRelation('category', new Category(['name' => 'Rifles']));
        $item->setRelation('rarity', new Rarity(['color' => '#d32ce6']));
        $variant = new ItemVariant(['edition' => SpecialVariant::Normal]);
        $variant->setRelation('item', $item);
        $instance = new ItemInstance(['float_value' => 0.1234, 'pattern_seed' => 661]);
        $instance->setRelation('variant', $variant);
        $snapshot = new ItemSnapshot;
        $snapshot->setRelation('instance', $instance)->setRelation('attachments', collect());

        $listing = new Listing(['kind' => ListingKind::FixedPrice, 'title' => $item->name, 'price' => 125]);
        $listing->state = ListingState::Active;

        return $listing->setRelation('snapshot', $snapshot)->setRelation('leadingBid', null);
    }
}
