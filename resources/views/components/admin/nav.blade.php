@props(['messagesUrl' => null])

@php
    $links = array_filter([
        'Messages' => $messagesUrl ? ['url' => $messagesUrl, 'active' => request()->routeIs('admin.messages.*')] : null,
        'Products' => ['url' => route('admin.products.index'), 'active' => request()->routeIs('admin.products.*')],
        'Services' => ['url' => route('admin.services.index'), 'active' => request()->routeIs('admin.services.*')],
        'Past work' => ['url' => route('admin.work.index'), 'active' => request()->routeIs('admin.work.*')],
    ]);
@endphp

<nav aria-label="Admin" class="mb-8 flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-4">
    <ul class="flex flex-wrap items-center gap-2">
        @foreach ($links as $label => $link)
            <li>
                <a href="{{ $link['url'] }}"
                    @if ($link['active']) aria-current="page" @endif
                    @class([
                        'inline-block rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        'bg-primary-500/20 text-white' => $link['active'],
                        'text-glacier-300 hover:bg-white/5 hover:text-white' => ! $link['active'],
                    ])>{{ $label }}</a>
            </li>
        @endforeach
        <li>
            <a href="{{ route('home') }}" class="inline-block rounded-lg px-3 py-2 text-sm text-glacier-400 hover:text-white">View site</a>
        </li>
    </ul>

    @auth
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="text-sm text-glacier-300 hover:text-white">Sign out</button>
        </form>
    @endauth
</nav>
