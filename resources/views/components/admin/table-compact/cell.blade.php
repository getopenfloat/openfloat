@props(['nowrap' => false])

<td {{ $attributes->class(['px-5 py-4', 'whitespace-nowrap' => $nowrap]) }}>{{ $slot }}</td>
