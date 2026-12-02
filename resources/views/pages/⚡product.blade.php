<?php

use App\Enums\ProductAudience;
use App\Models\Product;
use App\Support\ResponsiveImage;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component
{
    public Product $product;

    /**
     * Only active products have a page.
     */
    public function mount(): void
    {
        abort_unless($this->product->active, 404);
    }

    /**
     * Where the demo request button sends people: the contact form with the project type chosen.
     */
    public function demoRequestUrl(): string
    {
        return route('home', ['type' => 'scribe-demo']).'#contact';
    }

    /**
     * Schema.org description of the product for search engines.
     *
     * @return array<string, mixed>
     */
    public function structuredData(): array
    {
        $isSoftware = $this->product->priceKind() !== 'variable';

        $data = [
            '@context' => 'https://schema.org',
            '@type' => $isSoftware ? 'SoftwareApplication' : 'Product',
            'name' => $this->product->name,
            'description' => $this->product->tagline ?? $this->product->description,
            'url' => route('products.show', $this->product),
            'brand' => ['@type' => 'Brand', 'name' => 'Glacial Studio'],
        ];

        if ($isSoftware) {
            $data['applicationCategory'] = $this->product->audience === ProductAudience::Business
                ? 'BusinessApplication'
                : 'LifestyleApplication';
            $data['operatingSystem'] = 'Web browser';
        }

        if ($this->product->hasImage()) {
            $data['image'] = ResponsiveImage::for($this->product->img)['src'];
        }

        $price = match ($this->product->priceKind()) {
            'yearly' => $this->product->yearly_price,
            'monthly' => $this->product->monthly_price,
            'one_time' => $this->product->one_time_price,
            'free' => 0,
            default => null,
        };

        if ($price !== null) {
            $data['offers'] = ['@type' => 'Offer', 'price' => (string) $price, 'priceCurrency' => 'GBP'];
        }

        return $data;
    }

    public function render(): View
    {
        return $this->view()->title("{$this->product->name} - Glacial Studio");
    }
};

?>

<div>
    <livewire:header />

    <main id="main-content" class="min-h-screen bg-glacier-950">
        {{-- Hero --}}
        <section class="container-custom pt-20 lg:pt-28 pb-12">
            <div class="max-w-5xl mx-auto grid lg:grid-cols-2 gap-10 lg:gap-14 items-center">
                <div class="space-y-6">
                    <a href="{{ route('home') }}#products" class="inline-flex items-center text-sm text-glacier-400 hover:text-white transition-colors duration-200">
                        <i class="fa-solid fa-arrow-left mr-2" aria-hidden="true"></i>
                        All products
                    </a>
                    <div>
                        <span class="section-label">
                            <i class="fa-solid fa-box text-[10px]" aria-hidden="true"></i>
                            {{ $product->audience === ProductAudience::Business ? 'For business' : 'App' }}
                        </span>
                    </div>
                    <h1 class="text-4xl md:text-5xl font-display font-bold text-white leading-tight">
                        {{ $product->name }}
                    </h1>
                    <p class="text-lg text-glacier-300 leading-relaxed">
                        {{ $product->tagline ?? $product->description }}
                    </p>
                    <p class="text-xl text-primary-400 font-semibold" id="pricing">
                        {{ $product->priceLabel() }}
                    </p>

                    <div class="flex flex-col sm:flex-row gap-4">
                        @if ($product->demo_request)
                            <a href="{{ $this->demoRequestUrl() }}" class="btn-primary group" data-track="cta" data-track-target="demo-request">
                                <i class="fa-solid fa-calendar mr-2" aria-hidden="true"></i>
                                {{ $product->cta_label ?? 'Request a demo' }}
                            </a>
                            @if ($product->isLive())
                                <a href="{{ $product->link }}" target="_blank" rel="noopener noreferrer" class="btn-secondary group" data-track="product" data-track-target="{{ $product->slug }}">
                                    <i class="fa-solid fa-external-link-alt mr-2" aria-hidden="true"></i>
                                    Visit site
                                    <span class="sr-only">(opens in a new tab)</span>
                                </a>
                            @endif
                        @elseif ($product->isLive())
                            <a href="{{ $product->link }}" target="_blank" rel="noopener noreferrer" class="btn-primary group" data-track="product" data-track-target="{{ $product->slug }}">
                                <i class="fa-solid fa-external-link-alt mr-2" aria-hidden="true"></i>
                                {{ $product->cta_label ?? 'Visit site' }}
                                <span class="sr-only">(opens in a new tab)</span>
                            </a>
                        @else
                            <span class="btn-secondary opacity-60 cursor-not-allowed" aria-disabled="true">Coming soon</span>
                        @endif
                    </div>
                </div>

                @if ($product->hasImage())
                    <div class="glass-card p-3 overflow-hidden">
                        <x-picture :file="$product->img" :alt="$product->name" :eager="true" class="w-full rounded-xl object-cover" />
                    </div>
                @endif
            </div>
        </section>

        <div class="container-custom pb-20 lg:pb-28">
            <div class="max-w-5xl mx-auto space-y-14">
                @if (filled($product->long_description))
                    <section class="glass-card p-8 md:p-10">
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">About {{ $product->name }}</h2>
                        <div class="text-glacier-400 leading-relaxed whitespace-pre-line">{{ $product->long_description }}</div>
                    </section>
                @endif

                @if (filled($product->highlights))
                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-6">Highlights</h2>
                        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach ($product->highlights as $highlight)
                                <div class="glass-card p-6">
                                    <h3 class="text-white font-semibold mb-2 font-sans">{{ $highlight['title'] ?? '' }}</h3>
                                    <p class="text-sm text-glacier-400 leading-relaxed">{{ $highlight['description'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($product->features !== [])
                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-6">Features</h2>
                        <ul class="grid sm:grid-cols-2 gap-3">
                            @foreach ($product->features as $feature)
                                <li class="flex items-center text-glacier-300">
                                    <i class="fa-solid fa-check text-primary-400 mr-3 text-sm" aria-hidden="true"></i>
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (filled($product->screenshots))
                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-6">Screenshots</h2>
                        <div class="grid sm:grid-cols-2 gap-6">
                            @foreach ($product->screenshots as $screenshot)
                                <img src="{{ \App\Support\ResponsiveImage::for($screenshot['img'] ?? '')['src'] }}" alt="{{ $screenshot['alt'] ?? $product->name.' screenshot' }}"
                                    loading="lazy" decoding="async" class="w-full rounded-xl border border-white/6" />
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (filled($product->faq))
                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-6">Questions</h2>
                        <div class="space-y-3">
                            @foreach ($product->faq as $item)
                                <details class="glass-card p-5 group">
                                    <summary class="cursor-pointer text-white font-medium focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-400 rounded">
                                        {{ $item['question'] ?? '' }}
                                    </summary>
                                    <p class="mt-3 text-glacier-400 leading-relaxed">{{ $item['answer'] ?? '' }}</p>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Closing call to action --}}
                <section class="glass-card p-8 sm:p-10 text-center">
                    <h2 class="text-2xl font-display font-semibold text-white mb-4">
                        {{ $product->demo_request ? "See {$product->name} in action" : "Questions about {$product->name}?" }}
                    </h2>
                    <p class="text-glacier-400 mb-6 leading-relaxed max-w-xl mx-auto">
                        @if ($product->demo_request)
                            Tell me a little about your operation and I'll arrange a walkthrough.
                        @else
                            Get in touch and I'll be happy to help.
                        @endif
                    </p>
                    <a href="{{ $product->demo_request ? $this->demoRequestUrl() : route('home').'#contact' }}" class="btn-primary">
                        {{ $product->demo_request ? ($product->cta_label ?? 'Request a demo') : 'Get in touch' }}
                    </a>
                </section>
            </div>
        </div>
    </main>

    <livewire:footer />

    <script type="application/ld+json">
        {!! json_encode($this->structuredData(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>
</div>
