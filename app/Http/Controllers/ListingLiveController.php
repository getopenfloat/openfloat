<?php

namespace App\Http\Controllers;

use App\Enums\ListingState;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListingLiveController extends Controller
{
    // Sends the listing cards, then a fresh card whenever PostgreSQL reports a change to one of them.
    public function events(Request $request): StreamedResponse
    {
        $input = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['required', 'integer', 'min:1'],
            'context' => ['required', 'in:market,details'],
        ]);
        // All int ids
        $ids = array_map('intval', $input['ids']);
        $linked = $input['context'] === 'market';

        return response()->stream(function () use ($ids, $linked): void {
            set_time_limit(90);
            $pdo = DB::connection()->getPdo();
            $pdo->exec('LISTEN openfloat_listing_changed');
            try {
                $this->sendCards($ids, $linked);
                $this->streamChanges($pdo, $ids, $linked);
            } finally {
                $pdo->exec('UNLISTEN openfloat_listing_changed');
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    // Sends a fresh card per change for up to a minute
    private function streamChanges(PDO $pdo, array $ids, bool $linked): void
    {
        $watched = array_flip($ids);
        $endsAt = microtime(true) + 60;

        while (! connection_aborted() && microtime(true) < $endsAt) {
            $notification = $pdo->pgsqlGetNotify(PDO::FETCH_ASSOC, 1000);

            if ($notification === false) {
                echo ": keep-alive\n\n";
                $this->flush();

                continue;
            }

            $id = (int) $notification['payload'];
            if (isset($watched[$id])) {
                $this->sendCards([$id], $linked);
            }
        }
    }

    private function sendCards(array $ids, bool $linked): void
    {
        auth()->user()?->forgetFollows();

        $listings = Listing::query()
            ->whereKey($ids)
            ->where('state', '!=', ListingState::Draft)
            ->with([
                'leadingBid',
                'purchase.buyer',
                'snapshot.instance.variant.item.rarity',
                'snapshot.instance.variant.item.category.parent',
                'snapshot.attachments.variant.item.category',
            ])
            ->withCount(['bids', 'followers'])
            ->get()
            ->keyBy('id');

        $cards = [];
        foreach ($ids as $id) {
            $listing = $listings->get($id);
            $cards[$id] = $listing ? view('partials.live-listing', compact('listing', 'linked'))->render() : null;
        }
        echo 'data: '.json_encode($cards, JSON_FORCE_OBJECT)."\n\n";
        $this->flush();
    }

    private function flush(): void
    {
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }
}
