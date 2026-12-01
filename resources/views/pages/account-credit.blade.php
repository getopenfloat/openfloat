@use('App\Enums\MovementKind')

@extends('layouts.app')

@section('title', 'Credit | OpenFloat')

@section('content')
    @include('partials.account-tabs')

    <h1 class="mb-3 text-3xl font-bold">Credit</h1>
    <p class="text-foreground-muted mb-6">Your balance and every credit movement. Movements can't be edited or deleted.</p>

    <div class="mb-8 grid gap-4 md:grid-cols-[1fr_1fr_1fr_1.4fr]">
        <div class="border-border bg-card rounded-xl border p-4">
            <p class="text-foreground-muted text-sm">Total balance</p>
            <x-credit class="text-2xl font-semibold" :amount="$credit['total']" />
        </div>
        <div class="border-border bg-card rounded-xl border p-4">
            <p class="text-foreground-muted text-sm">Available</p>
            <x-credit class="text-2xl font-semibold" :amount="$credit['available']" />
        </div>
        <div class="border-border bg-card rounded-xl border p-4">
            <p class="text-foreground-muted text-sm">On hold (leading bids)</p>
            <x-credit class="text-2xl font-semibold" :amount="$credit['reserved']" />
        </div>

        @can('activeAccount', App\Models\User::class)
            <form class="border-border bg-card flex flex-col gap-3 rounded-xl border p-4" method="POST"
                action="{{ route('account.credit.store') }}">
                @csrf
                <x-form-field name="amount" label="Top up (test credit, no real payment)" type="number" :value="old('amount')"
                    min="0.01" max="10000" step="0.01" required />
                <button class="btn btn-primary" type="submit">Add credit</button>
            </form>
        @endcan
    </div>

    <div class="border-border bg-card overflow-x-auto rounded-xl border">
        <table class="w-full text-left text-sm">
            <thead class="border-border text-foreground-muted border-b">
                <tr>
                    <th class="px-4 py-3 font-medium" scope="col">Date</th>
                    <th class="px-4 py-3 font-medium" scope="col">Type</th>
                    <th class="px-4 py-3 font-medium" scope="col">Item</th>
                    <th class="px-4 py-3 text-right font-medium" scope="col">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-border divide-y">
                @forelse ($movements as $movement)
                    @php($listing = $movement->purchase?->listing)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">
                            <time
                                datetime="{{ $movement->created_at->toIso8601String() }}">{{ $movement->created_at->format('j M Y, H:i') }}</time>
                        </td>
                        <td class="px-4 py-3">
                            {{ match ($movement->kind) {
                                MovementKind::TopUp => 'Top-up',
                                MovementKind::PurchaseDebit => 'Purchase',
                                MovementKind::PurchaseCredit => 'Sale',
                            } }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($listing)
                                <a class="hover:underline"
                                    href="{{ route('listings.show', $listing) }}">{{ $listing->snapshot->observed_name }}</a>
                            @else
                                <span class="text-foreground-muted">—</span>
                            @endif
                        </td>
                        <td @class([
                            'px-4 py-3 text-right font-semibold tabular-nums',
                            'text-destructive' => $movement->amount < 0,
                            'text-success' => $movement->amount > 0,
                        ])>{{ $movement->amount > 0 ? '+' : '' }}{{ $movement->amount }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="text-foreground-muted px-4 py-6 text-center" colspan="4">No credit movements yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $movements->links() }}</div>
@endsection
