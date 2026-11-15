<?php

namespace App\Http\Controllers;

use App\Enums\AccountState;
use App\Models\Listing;
use App\Models\SellerRating;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->state === AccountState::Active, 403);

        return view('pages.profile-edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->state === AccountState::Active, 403);

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:250'],
            'biography' => ['nullable', 'string', 'max:2000'],
            'picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);

        unset($data['picture']);
        $user = $request->user();
        $oldPicture = $user->picture;
        $path = null;

        if ($request->hasFile('picture')) {
            $path = $request->file('picture')->storePublicly('profile-pictures/'.$user->id, 'public');
            abort_unless(is_string($path), 500, 'Could not save the profile picture.');
            $data['picture'] = '/storage/'.$path;
        }

        try {
            $user->update($data);
        } catch (\Throwable $exception) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        if ($path !== null && str_starts_with($oldPicture ?? '', '/storage/profile-pictures/'.$user->id.'/')) {
            Storage::disk('public')->delete(substr($oldPicture, strlen('/storage/')));
        }

        return redirect()->route('profile.show', $user)->withSuccess('Your profile has been saved.');
    }

    public function show(User $user): View
    {
        $listings = Listing::activeForMarket()
            ->whereHas('seller', fn ($query) => $query->where('user_account.id', $user->id))
            ->with([
                'leadingBid',
                ...Listing::ITEM_RELATIONS,
            ])
            ->withCount(['bids', 'followers'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(12, ['*'], 'listings_page')->withQueryString();

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        $ratingsQuery = SellerRating::query()
            ->whereHas('purchase.listing.seller', fn ($query) => $query->where('user_account.id', $user->id));

        $averageRating = (clone $ratingsQuery)->avg('score');
        $ratings = $ratingsQuery->with('purchase.buyer')
            ->orderByDesc('created_at')->orderByDesc('purchase_id')
            ->paginate(10, ['*'], 'ratings_page')->withQueryString();
        abort_if($ratings->currentPage() > $ratings->lastPage(), 404);
        $ratingCount = $ratings->total();

        return view('pages.profile', compact('user', 'listings', 'ratings', 'ratingCount', 'averageRating'));
    }
}
