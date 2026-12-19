@php
    $category = $listing->snapshot->instance->variant->item->category;
    $name = $listing->snapshot->observed_name;

    $trail = [];
    while ($category) {
        array_unshift($trail, $category);
        $category = $category->parent;
    }
    $crumbs = [['Market', route('market')]];
    $codes = [];
    foreach ($trail as $category) {
        $codes[] = $category->code;
        $crumbs[] = [$category->name, route('market', ['category' => implode('/', $codes)])];
    }
@endphp

<nav aria-label="Breadcrumb">
    <ol class="text-foreground-muted flex flex-wrap items-center gap-x-1.5 gap-y-1 text-sm">
        @foreach ($crumbs as [$label, $url])
            <li class="flex items-center gap-1.5">
                <a class="hover:text-foreground hover:underline" href="{{ $url }}">{{ $label }}</a>
                <x-icons.chevron direction="right" class="size-3.5 opacity-60" />
            </li>
        @endforeach
        <li class="text-foreground font-medium">{{ $name }}</li>
    </ol>
</nav>
