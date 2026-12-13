@use('App\Enums\MovementKind')
@use('App\Support\Format')
@use('Illuminate\Support\Str')
@php
    $balance = 0;
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>OpenFloat credit statement</title>
    <style>
        @font-face {
            font-family: 'Barlow';
            font-weight: normal;
            src: url('{{ resource_path('fonts/Barlow-400.ttf') }}');
        }

        @font-face {
            font-family: 'Barlow';
            font-weight: bold;
            src: url('{{ resource_path('fonts/Barlow-700.ttf') }}');
        }

        @page {
            margin: 1.8cm 1.6cm 2.2cm;
        }

        body {
            font-family: 'Barlow', 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #111;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td,
        th {
            padding: 4px 0;
            text-align: left;
            vertical-align: top;
        }

        h1 {
            font-size: 24px;
            margin: 18px 0 14px;
        }

        h2 {
            font-size: 14px;
            margin: 22px 0 6px;
            padding-bottom: 4px;
            border-bottom: 1.5px solid #111;
        }

        h3 {
            font-size: 12px;
            margin: 14px 0 2px;
            color: #1d771d;
        }

        .label {
            font-weight: bold;
        }

        .muted {
            color: #666;
        }

        .accent {
            color: #1d771d;
        }

        .number {
            text-align: right;
            white-space: nowrap;
        }

        .total td {
            font-weight: bold;
            border-top: 1px solid #111;
        }

        .movements th {
            border-bottom: 1px solid #111;
        }

        .movements td {
            border-bottom: 1px solid #e5e5e5;
        }

        .movements .number {
            width: 16%;
        }

        footer {
            position: fixed;
            bottom: -1.4cm;
            left: 0;
            right: 0;
            border-top: 1px solid #ccc;
            padding-top: 6px;
        }

        .page:after {
            content: 'Page ' counter(page);
        }
    </style>
</head>

<body>
    <footer class="muted">
        <table>
            <tr>
                <td>OpenFloat credit statement for {{ $user->display_name }}</td>
                <td class="number page"></td>
            </tr>
        </table>
    </footer>

    <table>
        <tr>
            <td><img src="{{ public_path('images/logo-full.png') }}" alt="OpenFloat" height="30"></td>
            <td class="number muted">Issued {{ now()->format('j M Y') }}</td>
        </tr>
    </table>

    <h1>Credit statement</h1>

    <table>
        <tr>
            <td style="width: 55%">
                <span class="label accent">{{ $user->display_name }}</span><br>
                {{ $user->email }}
            </td>
            <td>
                <span class="label">Statement period</span><br>
                @if ($movements->isNotEmpty())
                    {{ $movements->first()->created_at->format('j M Y') }} to {{ now()->format('j M Y') }}
                @else
                    Up to {{ now()->format('j M Y') }}
                @endif
                <br><br>
                <span class="label">Account number</span><br>
                {{ str_pad($user->id, 8, '0', STR_PAD_LEFT) }}
            </td>
        </tr>
    </table>

    <table>
        <tr>
            <td style="width: 50%">
                <h2>Account summary</h2>
                <table>
                    <tr>
                        <td>Opening balance</td>
                        <td class="number">0.00</td>
                    </tr>
                    @foreach (MovementKind::cases() as $kind)
                        <tr>
                            <td>{{ Str::plural($kind->label()) }}</td>
                            <td class="number">{{ Format::credit($movements->where('kind', $kind)->sum('amount')) }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total">
                        <td>Closing balance</td>
                        <td class="number">{{ Format::credit($movements->sum('amount')) }}</td>
                    </tr>
                </table>
            </td>
            <td style="width: 6%"></td>
            <td>
                <h2>About this statement</h2>
                <p>Every credit movement on your account since it was opened, oldest first. Amounts are in
                    OpenFloat credits.</p>
                <p class="muted">All amounts are test credit. No real money was involved, so your tax office will
                    probably not be impressed.</p>
            </td>
        </tr>
    </table>

    <h2>Transaction details</h2>

    @forelse ($movements->groupBy(fn ($movement) => $movement->created_at->format('F Y')) as $month => $rows)
        <h3>{{ $month }}</h3>
        <table class="movements">
            <thead>
                <tr>
                    <th scope="col" style="width: 16%">Date</th>
                    <th scope="col">Description</th>
                    <th scope="col" class="number">Out</th>
                    <th scope="col" class="number">In</th>
                    <th scope="col" class="number">Balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $movement)
                    @php
                        $balance += $movement->amount;
                        $item = $movement->purchase?->listing->snapshot->observed_name;
                    @endphp
                    <tr>
                        <td>{{ $movement->created_at->format('j M, H:i') }}</td>
                        <td>
                            {{ $movement->kind->label() }}
                            @if ($item)
                                <span class="muted">· {{ $item }}</span>
                            @endif
                        </td>
                        <td class="number">{{ $movement->amount < 0 ? Format::credit(-$movement->amount) : '' }}</td>
                        <td class="number">{{ $movement->amount > 0 ? Format::credit($movement->amount) : '' }}</td>
                        <td class="number">{{ Format::credit($balance) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p class="muted">No credit movements yet.</p>
    @endforelse
</body>

</html>
