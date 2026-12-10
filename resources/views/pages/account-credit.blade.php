@use('App\Enums\MovementKind')

@extends('layouts.account')

@section('title', 'Credit | OpenFloat')

@section('settings')

    <div class="mb-8 grid gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <dl class="grid gap-4 sm:grid-cols-3">
            @foreach ([['Total balance', 'total'], ['Available', 'available'], ['On hold (leading bids)', 'reserved']] as [$label, $key])
                <div class="border-border bg-card rounded-xl border p-4">
                    <dt class="text-foreground-muted text-sm">{{ $label }}</dt>
                    <dd><x-credit class="text-2xl font-semibold" :amount="$credit[$key]" /></dd>
                </div>
            @endforeach
        </dl>

        @can('activeAccount', App\Models\User::class)
            <form class="border-border bg-card flex flex-col gap-2 rounded-xl border p-4" method="POST"
                action="{{ route('account.credit.store') }}">
                @csrf
                <label class="text-sm font-medium" for="amount">Top up (test credit, no real payment)</label>
                <div class="flex gap-2">
                    <input @class([
                        'input min-w-0 flex-1',
                        'border-destructive' => $errors->has('amount'),
                    ]) id="amount" name="amount" type="number" value="{{ old('amount') }}"
                        min="0.01" max="10000" step="0.01" required>
                    <button class="btn btn-primary shrink-0" type="submit">Add credit</button>
                </div>
                @error('amount')
                    <x-alert type="error" id="amount-error" class="p-2 text-sm">{{ $message }}</x-alert>
                @enderror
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
