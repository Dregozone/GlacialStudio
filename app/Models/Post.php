<?php

namespace App\Models;

use App\Support\ResponsiveImage;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'cover_image',
        'published_at',
        'active',
    ];

    /**
     * Give new posts a unique slug from their title when none is set.
     */
    protected static function booted(): void
    {
        static::creating(function (Post $post): void {
            if (blank($post->slug)) {
                $slug = Str::slug($post->title);
                $suffix = 2;
                $candidate = $slug;

                while (static::query()->where('slug', $candidate)->exists()) {
                    $candidate = "{$slug}-{$suffix}";
                    $suffix++;
                }

                $post->slug = $candidate;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'active' => 'boolean',
        ];
    }

    /**
     * Only posts that are active and whose publish date has come.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestPublished(Builder $query): void
    {
        $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * Whether the post can be seen on the site.
     */
    public function isPublished(): bool
    {
        return $this->active
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    /**
     * The Markdown body as HTML, with any raw HTML and unsafe links (javascript:, data: and so on) stripped.
     */
    public function bodyHtml(): string
    {
        return Str::markdown($this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * The summary used on cards and in meta descriptions: the excerpt, or the start of the body.
     */
    public function summary(): string
    {
        if (filled($this->excerpt)) {
            return $this->excerpt;
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->bodyHtml()))), 160);
    }

    /**
     * Roughly how many minutes the post takes to read, at 200 words a minute.
     */
    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->bodyHtml())) / 200));
    }

    /**
     * Whether the cover image file exists, in public/img or in uploaded storage.
     */
    public function hasCoverImage(): bool
    {
        return filled($this->cover_image) && ResponsiveImage::exists($this->cover_image);
    }
}
