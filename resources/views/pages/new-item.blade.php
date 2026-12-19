@extends('layouts.app')

@section('title', 'New item | OpenFloat')

@section('content')
    <x-page-header class="mb-8" title="New item" description="Every copy gets its own random float and pattern seed." />

    <x-catalogue-search :action="route('inventory.new')" :query="$query" :results="$variants">
        <x-slot:before>
            @error('variant_id')
                <x-alert type="error" class="mb-8">{{ $message }}</x-alert>
            @enderror
        </x-slot:before>

        @foreach ($variants as $variant)
            <x-catalogue-card :image="$variant->image ?: $variant->item->image" :name="$variant->item->name" :color="$variant->item->rarity?->color" :subtitle="$variant->edition->label()">
                @can('activeAccount', \App\Models\User::class)
                    <form method="POST" action="{{ route('inventory.store') }}">
                        @csrf
                        <input name="variant_id" type="hidden" value="{{ $variant->id }}">
                        <button class="btn btn-sm w-full" type="submit">Add to inventory<span class="sr-only">:
                                {{ $variant->item->name }}, {{ $variant->edition->label() }}</span></button>
                    </form>
                @endcan
            </x-catalogue-card>
        @endforeach
    </x-catalogue-search>
@endsection
