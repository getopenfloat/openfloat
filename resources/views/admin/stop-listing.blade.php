<form method="POST" action="{{ route('admin.listings.stop', $params) }}">
    @csrf
    <button type="button" class="btn btn-sm btn-destructive whitespace-nowrap" commandfor="stop-{{ $listing->id }}"
        command="show-modal">Stop listing</button>
    <x-confirm-dialog :id="'stop-' . $listing->id" :title="'Stop listing #' . $listing->id . '?'" confirm="Stop listing" :action="route('admin.listings.stop', $params)" reason>
        This immediately stops trading on {{ $listing->displayTitle() }} and releases any reserved bid credit.
    </x-confirm-dialog>
</form>
