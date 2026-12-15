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

    // How long a live stream stays open. `php artisan serve` (cli-server) has a single worker on Windows and doesn't
    // notice when the browser leaves, so a 60 s stream would block every other page. There we close right after the
    // first frame: EventSource reconnects by itself a few seconds later and gets the current state again.
    public static function streamSeconds(): int
    {
        return PHP_SAPI === 'cli-server' ? 0 : 60;
    }

    // Sends a fresh card per change for up to a minute
    private function streamChanges(PDO $pdo, array $ids, bool $linked): void
    {
        $watched = array_flip($ids);
        $endsAt = microtime(true) + self::streamSeconds();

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
        auth()->user()?->forgetCredit();

        $listings = Listing::query()
            ->whereKey($ids)
            ->where('state', '!=', ListingState::Draft)
            ->whereNull('deleted_at')
            ->with($linked ? ['leadingBid', 'purchase.buyer', ...Listing::ITEM_RELATIONS] : Listing::DETAIL_RELATIONS)
            ->withCount(['bids', 'followers'])
            ->get()
            ->keyBy('id');

        $view = $linked ? 'partials.live-listing' : 'partials.listing-details';
        $cards = [];
        foreach ($ids as $id) {
            $listing = $listings->get($id);
            $details = $listing && ! $linked ? ListingController::detailsData($listing) : [];
            $cards[$id] = $listing ? view($view, [...compact('listing', 'linked'), ...$details])->render() : null;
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
