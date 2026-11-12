@foreach ($listings as $listing)
    <x-item-card :listing="$listing" />
@endforeach
