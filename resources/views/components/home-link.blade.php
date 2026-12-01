@props([
    'flush' => false,
])

<a {{ $attributes->class('topbar-home')->merge([
    'href' => route('participant.home'),
    'aria-label' => __('Home'),
    'title' => __('Home'),
]) }} @if ($flush) data-nav @endif>
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M4.5 10.5 12 4l7.5 6.5V20a1.5 1.5 0 0 1-1.5 1.5h-4.25v-6h-3.5v6H6A1.5 1.5 0 0 1 4.5 20V10.5Z"
              stroke="currentColor"
              stroke-width="1.75"
              stroke-linejoin="round"/>
    </svg>
</a>
