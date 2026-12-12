{{-- Heading and tabs shared by the Trades pages. --}}
<x-page-header title="My trades" :back="route('account.overview')" />

<x-tabs class="mb-6" label="Trades" :tabs="[
    ['Purchases', route('account.trades', 'purchases'), request()->is('me/trades/purchases')],
    ['Sales', route('account.trades', 'sales'), request()->is('me/trades/sales')],
    ['My bids', route('account.bids'), request()->is('me/trades/bids')],
    ['Statistics', route('account.stats'), request()->is('me/trades/stats')],
]" />
