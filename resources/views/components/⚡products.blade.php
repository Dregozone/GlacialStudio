<?php

use App\Enums\ProductAudience;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function products(): Collection
    {
        return Product::query()->active()->ordered()->get();
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function businessProducts(): Collection
    {
        return $this->products->where('audience', ProductAudience::Business)->values();
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function consumerProducts(): Collection
    {
        return $this->products->where('audience', ProductAudience::Consumer)->values();
    }
};

?>

<section class="section-padding scroll-mt-20 lg:scroll-mt-24 bg-glacier-950" id="products">
    <div class="container-custom" x-data="{ shown: false }" x-intersect.once="shown = true">
        {{-- Section Header --}}
        <div class="text-center mb-16 lg:mb-20">
            <div
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                class="transition-all duration-700"
            >
                <span class="section-label">
                    <i class="fa-solid fa-box text-[10px]" aria-hidden="true"></i>
                    Products
                </span>
            </div>
            <h2
                class="text-3xl sm:text-4xl md:text-5xl font-display font-bold text-white mb-6"
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                style="transition: all 0.7s ease; transition-delay: 100ms;"
            >
                Software <span class="gradient-text">Products</span>
            </h2>
            <p
                class="text-lg text-glacier-400 max-w-3xl mx-auto leading-relaxed"
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                style="transition: all 0.7s ease; transition-delay: 200ms;"
            >
                Software built and run by Glacial Studio: a manufacturing system for business, and apps for everyday life.
            </p>
        </div>

        @if ($this->businessProducts->isNotEmpty())
            <div class="mb-16 lg:mb-20">
                <h3 class="text-2xl font-display font-semibold text-white mb-2">For business</h3>
                <p class="text-glacier-400 text-sm mb-8">Systems for manufacturers and teams, with a demo on request.</p>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                    @foreach ($this->businessProducts as $index => $product)
                        <x-product-card :product="$product" :delay="300 + ($index * 100)" />
                    @endforeach
                </div>
            </div>
        @endif

        @if ($this->consumerProducts->isNotEmpty())
            <div>
                <h3 class="text-2xl font-display font-semibold text-white mb-2">Apps</h3>
                <p class="text-glacier-400 text-sm mb-8">Apps and shops for everyday life.</p>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                    @foreach ($this->consumerProducts as $index => $product)
                        <x-product-card :product="$product" :delay="300 + ($index * 100)" />
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
