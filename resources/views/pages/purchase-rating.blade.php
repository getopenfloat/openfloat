@extends('layouts.app')

@section('title', 'Rate seller | OpenFloat')

@section('content')
    @php($snapshot = $purchase->listing->snapshot)
    <x-item-form-page title="Rate seller" :instance="$snapshot->instance" :snapshot="$snapshot" :description="'How was buying from ' . $purchase->listing->seller->display_name . '? Ratings are final.'">
        <form class="flex flex-col gap-6" method="POST" action="{{ route('purchases.rating.store', $purchase) }}"
            data-unsaved-form data-saved-values="{{ json_encode(['score' => null, 'comment' => null]) }}">
            @csrf
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-2 text-sm font-medium">Rating</legend>
                <div class="segmented border-border border">
                    @foreach ([1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Great', 5 => 'Excellent'] as $score => $word)
                        <label class="flex flex-col items-center gap-0.5 py-2">
                            <input name="score" type="radio" value="{{ $score }}" required
                                @checked((string) old('score') === (string) $score)>
                            <span class="flex items-center gap-1 text-base">
                                <x-icons.star class="size-4" />{{ $score }}
                            </span>
                            <span class="text-xs font-medium">{{ $word }}</span>
                        </label>
                    @endforeach
                </div>
                @error('score')
                    <x-alert type="error">{{ $message }}</x-alert>
                @enderror
            </fieldset>
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="comment">Comment (optional)</label>
                <textarea class="input @error('comment') border-destructive @enderror" id="comment" name="comment" rows="4"
                    maxlength="1000" placeholder="What went well, or what could have been better?">{{ is_scalar(old('comment')) ? old('comment') : '' }}</textarea>
                @error('comment')
                    <x-alert type="error">{{ $message }}</x-alert>
                @enderror
            </div>
            <div class="flex flex-wrap gap-3">
                <button class="btn btn-primary" type="submit">Submit rating</button>
                <a class="btn btn-ghost" href="{{ route('account.trades', 'purchases') }}" data-confirm-discard>Cancel</a>
            </div>
        </form>
    </x-item-form-page>
@endsection
