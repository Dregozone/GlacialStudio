@props(['product', 'delay' => 0])

@php
    $priceClasses = match ($product->priceKind()) {
        'free' => 'text-2xl font-bold text-green-400 font-sans',
        'one_time' => 'text-2xl font-bold text-primary-400 font-sans',
        default => 'text-primary-400 font-semibold',
    };
@endphp

<div
    class="glass-card group flex flex-col overflow-hidden"
    :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-8'"
    style="transition: all 0.7s ease; transition-delay: {{ $delay }}ms;"
>
    {{-- Product Image --}}
    <a href="{{ route('products.show', $product) }}" class="relative overflow-hidden block" tabindex="-1" aria-hidden="true">
        @if ($product->hasImage())
            <x-picture :file="$product->img"
                class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-700"
                alt="" />
            <div class="absolute inset-0 bg-linear-to-t from-glacier-950/80 via-glacier-950/20 to-transparent"></div>
        @else
            <div class="w-full h-48 bg-linear-to-br from-primary-500/10 to-cyan-500/10 flex items-center justify-center">
                <i class="fa-solid fa-code text-3xl text-primary-400/60" aria-hidden="true"></i>
            </div>
        @endif

        {{-- Status Badge --}}
        <div class="absolute top-4 right-4">
            @if ($product->isLive())
                <span class="inline-flex items-center gap-1.5 bg-green-500/90 backdrop-blur-xs text-white px-3 py-1 rounded-full text-xs font-semibold">
                    <span class="w-1.5 h-1.5 bg-white rounded-full animate-pulse" aria-hidden="true"></span>
                    Live
                </span>
            @else
                <span class="bg-amber-500/90 backdrop-blur-xs text-white px-3 py-1 rounded-full text-xs font-semibold">
                    Coming Soon
                </span>
            @endif
        </div>
    </a>

    {{-- Product Content --}}
    <div class="p-6 flex flex-col flex-1">
        <h4 class="text-xl font-display font-semibold text-white mb-3">
            <a href="{{ route('products.show', $product) }}" class="font-display hover:text-primary-300 transition-colors duration-200">
                {{ $product->name }}
            </a>
        </h4>

        <p class="text-glacier-400 mb-5 leading-relaxed text-sm flex-1">
            {{ $product->tagline ?? $product->description }}
        </p>

        {{-- Pricing --}}
        <div class="mb-5">
            <span class="{{ $priceClasses }}">{{ $product->priceLabel() }}</span>
        </div>

        {{-- Features --}}
        @if ($product->features !== [])
            <div class="mb-6">
                <h5 class="text-xs font-semibold text-glacier-400 mb-3 uppercase tracking-widest font-sans">Features</h5>
                <ul class="space-y-2">
                    @foreach ($product->features as $feature)
                        <li class="flex items-center text-sm text-glacier-400">
                            <i class="fa-solid fa-check text-primary-400 mr-2.5 text-xs" aria-hidden="true"></i>
                            {{ $feature }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Actions --}}
        <div class="mt-auto space-y-3">
            <a href="{{ route('products.show', $product) }}" class="btn-primary w-full group">
                {{ $product->demo_request ? 'Find out more' : 'View details' }}
                <span class="sr-only">about {{ $product->name }}</span>
                <i class="fa-solid fa-arrow-right ml-2 group-hover:translate-x-1 transition-transform duration-200" aria-hidden="true"></i>
            </a>
            @if ($product->isLive())
                <a href="{{ $product->link }}" target="_blank" rel="noopener noreferrer" data-track="product" data-track-target="{{ $product->slug }}"
                    class="btn-secondary w-full group">
                    <i class="fa-solid fa-external-link-alt mr-2 group-hover:scale-110 transition-transform duration-200" aria-hidden="true"></i>
                    Visit Site
                    <span class="sr-only">for {{ $product->name }} (opens in a new tab)</span>
                </a>
            @else
                <button disabled
                    class="w-full px-5 py-3 bg-white/5 text-glacier-500 rounded-xl border border-white/6 cursor-not-allowed text-sm font-medium" aria-disabled="true">
                    <i class="fa-solid fa-clock mr-2" aria-hidden="true"></i>
                    Coming Soon
                </button>
            @endif
        </div>
    </div>
</div>
