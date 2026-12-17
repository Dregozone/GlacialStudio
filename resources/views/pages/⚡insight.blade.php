<?php

use App\Models\Post;
use App\Support\ResponsiveImage;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component
{
    public Post $post;

    /**
     * Only published posts have a page: drafts, inactive and future posts are not found.
     */
    public function mount(): void
    {
        abort_unless($this->post->isPublished(), 404);
    }

    /**
     * The post's cover image URL, if it has one.
     */
    public function coverImageUrl(): ?string
    {
        return $this->post->hasCoverImage() ? ResponsiveImage::for($this->post->cover_image)['src'] : null;
    }

    /**
     * Schema.org description of the article for search engines.
     *
     * @return array<string, mixed>
     */
    public function structuredData(): array
    {
        $url = route('insights.show', $this->post);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $this->post->title,
            'description' => $this->post->summary(),
            'url' => $url,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'image' => $this->coverImageUrl() ?? asset('img/og-image.jpg'),
            'datePublished' => $this->post->published_at->toIso8601String(),
            'dateModified' => $this->post->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => 'Anders Learmonth', 'url' => route('meet-the-owner')],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Glacial Studio',
                'url' => route('home'),
                'logo' => ['@type' => 'ImageObject', 'url' => asset('img/gs-logo.png')],
            ],
        ]);
    }

    public function render(): View
    {
        return $this->view()
            ->title("{$this->post->title} - Glacial Studio")
            ->layoutData([
                'description' => $this->post->summary(),
                'ogType' => 'article',
                'ogImage' => $this->coverImageUrl(),
            ]);
    }
};

?>

<div>
    <livewire:header />

    <main id="main-content" class="min-h-screen bg-glacier-950">
        <article class="container-custom py-20 lg:py-28">
            <div class="max-w-3xl mx-auto">
                <a href="{{ route('insights.index') }}" class="inline-flex items-center text-sm text-glacier-400 hover:text-white transition-colors duration-200 mb-8">
                    <i class="fa-solid fa-arrow-left mr-2" aria-hidden="true"></i>
                    All insights
                </a>

                <header class="mb-10">
                    <h1 class="text-4xl md:text-5xl font-display font-bold text-white leading-tight mb-4">{{ $post->title }}</h1>
                    <p class="text-sm text-glacier-400">
                        By <a href="{{ route('meet-the-owner') }}" class="hover:text-white underline">Anders Learmonth</a>
                        · <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time>
                        · {{ $post->readingMinutes() }} min read
                    </p>
                </header>

                @if ($post->hasCoverImage())
                    <div class="glass-card p-2 mb-10 overflow-hidden">
                        <x-picture :file="$post->cover_image" alt="" :eager="true" class="w-full rounded-xl object-cover" />
                    </div>
                @endif

                <div class="insight-body">
                    {!! $post->bodyHtml() !!}
                </div>

                <aside class="glass-card p-8 mt-16 text-center">
                    <h2 class="text-2xl font-display font-semibold text-white mb-3">Have a project in mind?</h2>
                    <p class="text-glacier-400 mb-6">Tell me what you're planning and I'll give you a straight answer on what it would take.</p>
                    <a href="{{ route('home') }}#contact" class="btn-primary" data-track="cta" data-track-target="insight-contact">Get in touch</a>
                </aside>
            </div>
        </article>
    </main>

    <livewire:footer />

    <script type="application/ld+json">
        {!! json_encode($this->structuredData(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>
</div>
