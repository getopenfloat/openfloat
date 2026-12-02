@extends('layouts.app')

@section('title', 'Rate seller | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">Rate seller</h1>
    <p class="text-foreground/60 mb-8">Rate your purchase from {{ $purchase->listing->seller->display_name }}.
        Choose 1 for poor or 5 for excellent. Ratings cannot be changed after submission.</p>

    <div class="grid items-start gap-8 md:grid-cols-2">
        <section class="mx-auto w-full max-w-sm" aria-label="Purchased item">
            <x-item-display :instance="$purchase->listing->snapshot->instance" :snapshot="$purchase->listing->snapshot" />
        </section>
        <form class="flex flex-col gap-6" method="POST" action="{{ route('purchases.rating.store', $purchase) }}"
            data-unsaved-form data-saved-values="{{ json_encode(['score' => null, 'comment' => null]) }}">
            @csrf
            <x-form-field name="score" label="Rating (1–5)" type="number" :value="old('score')" min="1" max="5"
                step="1" required />
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="comment">Comment (optional)</label>
                <textarea class="input @error('comment') border-destructive @enderror" id="comment" name="comment" rows="4">{{ is_scalar(old('comment')) ? old('comment') : '' }}</textarea>
                @error('comment')
                    <x-alert type="error">{{ $message }}</x-alert>
                @enderror
            </div>
            <div class="flex flex-wrap gap-3">
                <button class="btn btn-primary" type="submit">Submit rating</button>
                <a class="btn" href="{{ route('account.trades', 'purchases') }}" data-confirm-discard>Back to
                    purchases</a>
            </div>
        </form>
    </div>
@endsection
