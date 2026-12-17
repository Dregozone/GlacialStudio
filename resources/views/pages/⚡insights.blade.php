<?php

use App\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app', ['description' => 'Practical notes from Glacial Studio on planning, pricing and building websites, web applications and software for UK small businesses.'])] #[Title('Insights - Glacial Studio')] class extends Component
{
    use WithPagination;

    /**
     * Posts shown on each page of the list.
     */
    public const PER_PAGE = 9;

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    #[Computed]
    public function posts(): LengthAwarePaginator
    {
        return Post::query()->published()->latestPublished()->paginate(self::PER_PAGE);
    }
};

?>

<div>
    <livewire:header />

    <main id="main-content" class="min-h-screen bg-glacier-950">
        <div class="container-custom py-20 lg:py-28">
            <div class="max-w-5xl mx-auto">
                <div class="mb-12">
                    <span class="section-label">
                        <i class="fa-solid fa-lightbulb text-[10px]" aria-hidden="true"></i>
                        Insights
                    </span>
                    <h1 class="text-4xl md:text-5xl font-display font-bold text-white leading-tight mt-2 mb-4">
                        Notes from the <span class="gradient-text">studio</span>
                    </h1>
                    <p class="text-lg text-glacier-400 max-w-3xl leading-relaxed">
                        Practical answers to the questions I hear most about planning, pricing and building websites and software.
                    </p>
                </div>

                @if ($this->posts->isEmpty())
                    <div class="glass-card p-8 text-glacier-300">
                        No posts yet. Check back soon, or <a href="{{ route('home') }}#contact" class="text-primary-400 hover:text-white underline">get in touch</a> with your question.
                    </div>
                @else
                    <ul class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                        @foreach ($this->posts as $post)
                            <li class="glass-card overflow-hidden flex flex-col">
                                @if ($post->hasCoverImage())
                                    <x-picture :file="$post->cover_image" alt="" class="w-full aspect-video object-cover" />
                                @endif
                                <div class="p-6 flex flex-col grow">
                                    <p class="text-xs text-glacier-400 mb-2">
                                        <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time>
                                        · {{ $post->readingMinutes() }} min read
                                    </p>
                                    <h2 class="text-xl font-display font-semibold text-white mb-3">
                                        <a href="{{ route('insights.show', $post) }}" class="hover:text-primary-300 transition-colors duration-200">{{ $post->title }}</a>
                                    </h2>
                                    <p class="text-sm text-glacier-400 leading-relaxed grow">{{ $post->summary() }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    @if ($this->posts->hasPages())
                        <nav aria-label="Insights pages" class="mt-12 flex items-center justify-between text-sm">
                            @if ($this->posts->onFirstPage())
                                <span></span>
                            @else
                                <a href="{{ $this->posts->previousPageUrl() }}" rel="prev" class="btn-secondary">Newer posts</a>
                            @endif

                            <span class="text-glacier-400">Page {{ $this->posts->currentPage() }} of {{ $this->posts->lastPage() }}</span>

                            @if ($this->posts->hasMorePages())
                                <a href="{{ $this->posts->nextPageUrl() }}" rel="next" class="btn-secondary">Older posts</a>
                            @else
                                <span></span>
                            @endif
                        </nav>
                    @endif
                @endif
            </div>
        </div>
    </main>

    <livewire:footer />
</div>
