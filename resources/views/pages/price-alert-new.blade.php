@extends('layouts.app')

@section('title', 'New price alert | OpenFloat')

@section('content')
    @if ($item)
        <div class="mx-auto max-w-2xl">
            <x-page-header title="New price alert" :back="route('price-alerts.index')" back-label="Price alerts"
                description="We'll notify you when this item is on sale at your price." />

            @error('alert')
                <x-alert type="error" class="mb-6">{{ $message }}</x-alert>
            @enderror

            <form class="card flex flex-col gap-6 p-5" method="POST" action="{{ route('price-alerts.store') }}">
                @csrf
                <div class="flex items-center gap-4">
                    @if ($item->image)
                        <img class="size-20 shrink-0 object-contain" src="{{ $item->image }}" alt="" width="80"
                            height="80">
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-lg font-semibold"><x-item.name :name="$item->name" :color="$item->rarity?->color" /></p>
                        <a class="text-primary text-sm hover:underline" href="{{ route('price-alerts.create') }}">Choose
                            another item</a>
                    </div>
                </div>

                @include('partials.price-alert-form', ['item' => $item])

                <div class="flex flex-wrap gap-3">
                    <button class="btn btn-primary" type="submit">Save price alert</button>
                    <a class="btn" href="{{ route('price-alerts.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    @else
        <x-page-header class="mb-8" title="New price alert" :back="route('price-alerts.index')" back-label="Price alerts"
            description="Choose the item you want, then your price, float and other filters." />

        <x-catalogue-search :action="route('price-alerts.create')" :query="$query" :results="$items">
            @foreach ($items as $result)
                <x-catalogue-card :image="$result->image" :name="$result->name" :color="$result->rarity?->color">
                    <a class="btn btn-sm w-full"
                        href="{{ route('price-alerts.create', ['item' => $result->id]) }}">Choose<span class="sr-only">
                            {{ $result->name }}</span></a>
                </x-catalogue-card>
            @endforeach
        </x-catalogue-search>
    @endif
@endsection
