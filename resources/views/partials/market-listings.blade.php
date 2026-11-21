@foreach ($listings as $listing)
    @include('partials.live-listing', ['listing' => $listing, 'linked' => true])
@endforeach
