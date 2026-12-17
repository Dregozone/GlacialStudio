<?php

use App\Models\Post;
use App\Services\BlogFeed;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    /**
     * Cards shown in the strip.
     */
    public const LIMIT = 3;

    /**
     * The newest insights: posts written here first, then posts from the external feed if one is configured.
     *
     * @return list<array{title: string, url: string, summary: string, published_at: ?Carbon, external: bool}>
     */
    #[Computed]
    public function insights(): array
    {
        $posts = Post::query()->published()->latestPublished()->limit(self::LIMIT)->get()
            ->map(fn (Post $post): array => [
                'title' => $post->title,
                'url' => route('insights.show', $post),
                'summary' => $post->summary(),
                'published_at' => $post->published_at,
                'external' => false,
            ])
            ->all();

        $remaining = self::LIMIT - count($posts);

        if ($remaining === 0) {
            return $posts;
        }

        $feedPosts = array_map(
            fn (array $item): array => [...$item, 'external' => true],
            app(BlogFeed::class)->latest($remaining),
        );

        return [...$posts, ...$feedPosts];
    }

    /**
     * Whether any post on this site is published, so the strip links to the insights list.
     */
    #[Computed]
    public function hasLocalPosts(): bool
    {
        return collect($this->insights)->contains('external', false);
    }
};

?>

<div>
    @if ($this->insights !== [])
        <section class="section-padding scroll-mt-20 lg:scroll-mt-24 bg-glacier-950 relative overflow-hidden" id="insights" aria-labelledby="insights-heading">
            <div class="absolute top-0 left-0 w-full h-px bg-linear-to-r from-transparent via-white/6 to-transparent" aria-hidden="true"></div>

            <div class="container-custom">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6 mb-12">
                    <div>
                        <span class="section-label">
                            <i class="fa-solid fa-lightbulb text-[10px]" aria-hidden="true"></i>
                            Insights
                        </span>
                        <h2 id="insights-heading" class="text-3xl sm:text-4xl font-display font-bold text-white mt-2">
                            Latest <span class="gradient-text">insights</span>
                        </h2>
                    </div>
                    @if ($this->hasLocalPosts)
                        <a href="{{ route('insights.index') }}" class="btn-secondary self-start sm:self-auto">All insights</a>
                    @endif
                </div>

                <ul class="grid md:grid-cols-3 gap-6 lg:gap-8">
                    @foreach ($this->insights as $insight)
                        <li class="glass-card p-6 flex flex-col">
                            @if ($insight['published_at'])
                                <p class="text-xs text-glacier-400 mb-2">
                                    <time datetime="{{ $insight['published_at']->toDateString() }}">{{ $insight['published_at']->format('j F Y') }}</time>
                                </p>
                            @endif
                            <h3 class="text-lg font-display font-semibold text-white mb-3">
                                @if ($insight['external'])
                                    <a href="{{ $insight['url'] }}" target="_blank" rel="noopener" class="hover:text-primary-300 transition-colors duration-200" data-track="cta" data-track-target="insight-external">
                                        {{ $insight['title'] }}
                                        <span class="sr-only">(opens in a new tab)</span>
                                    </a>
                                @else
                                    <a href="{{ $insight['url'] }}" class="hover:text-primary-300 transition-colors duration-200">{{ $insight['title'] }}</a>
                                @endif
                            </h3>
                            @if (filled($insight['summary']))
                                <p class="text-sm text-glacier-400 leading-relaxed">{{ $insight['summary'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</div>
