<?php

namespace App\Http\Controllers;

use App\Enums\AccountState;
use App\Models\Listing;
use App\Models\SellerRating;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        Gate::authorize('update', $user);

        return view('pages.profile-edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('update', $user);

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:250'],
            'biography' => ['nullable', 'string', 'max:2000'],
            'picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);

        unset($data['picture']);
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

    // Close your own account. close_account() (schema.sql) does the work: it stops your active listings and the
    // auctions you lead, wipes your personal details and keeps the account as "Deleted user" so old trades still make sense.
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('delete', $user);

        try {
            // Own error bag, so a wrong password here doesn't also show up in the "Change password" form.
            $request->validateWithBag('deleteAccount', [
                'current_password' => ['required', 'string', 'current_password'],
                'confirm' => ['accepted'],
            ], ['confirm.accepted' => 'Tick the box to confirm you want to delete your account.']);
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('profile.edit').'#delete-account');
        }

        $oldPicture = $user->picture;

        DB::transaction(fn () => DB::select('select close_account(?)', [$user->id]));

        // The database cleared remember_token, so refresh first: otherwise logout() would write a new one back.
        $user->refresh();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (str_starts_with($oldPicture ?? '', '/storage/profile-pictures/'.$user->id.'/')) {
            Storage::disk('public')->deleteDirectory('profile-pictures/'.$user->id);
        }

        return redirect()->route('landing')->withSuccess('Your account has been deleted.');
    }

    public function show(User $user): View
    {
        abort_if($user->state === AccountState::Invited, 404);

        $listings = Listing::activeForMarket()
            ->whereRelation('seller', 'user_account.id', $user->id)
            ->with([
                'leadingBid',
                ...Listing::ITEM_RELATIONS,
            ])
            ->withCount(['bids', 'followers'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(12, ['*'], 'listings_page')->withQueryString();

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        $ratingsQuery = SellerRating::query()
            ->whereRelation('purchase.listing.seller', 'user_account.id', $user->id);

        $averageRating = $ratingsQuery->avg('score');
        $ratings = $ratingsQuery->with('purchase.buyer')
            ->orderByDesc('created_at')->orderByDesc('purchase_id')
            ->paginate(10, ['*'], 'ratings_page')->withQueryString();
        abort_if($ratings->currentPage() > $ratings->lastPage(), 404);
        $ratingCount = $ratings->total();

        return view('pages.profile', compact('user', 'listings', 'ratings', 'ratingCount', 'averageRating'));
    }
}
