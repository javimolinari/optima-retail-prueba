@props(['status'])

<span {{ $attributes->class(['badge rounded-pill', $status->badgeClass()]) }}>{{ $status->label() }}</span>
