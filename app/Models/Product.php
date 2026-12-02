<?php

namespace App\Models;

use App\Enums\ProductAudience;
use App\Support\ResponsiveImage;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'audience',
        'description',
        'tagline',
        'long_description',
        'highlights',
        'faq',
        'screenshots',
        'cta_label',
        'demo_request',
        'features',
        'default',
        'monthly_price',
        'yearly_price',
        'one_time_price',
        'active',
        'order',
        'img',
        'link',
    ];

    /**
     * Give new products a unique slug from their name when none is set.
     */
    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (blank($product->slug)) {
                $slug = Str::slug($product->name);
                $suffix = 2;
                $candidate = $slug;

                while (static::query()->where('slug', $candidate)->exists()) {
                    $candidate = "{$slug}-{$suffix}";
                    $suffix++;
                }

                $product->slug = $candidate;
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
            'audience' => ProductAudience::class,
            'highlights' => 'array',
            'faq' => 'array',
            'screenshots' => 'array',
            'demo_request' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /**
     * Only rows marked as active.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * Sort by the display order column, then by id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('order')->orderBy('id');
    }

    /**
     * The pipe-delimited features column as a list, without empty entries. Accepts a list or a pipe string when set.
     *
     * @return Attribute<list<string>, list<string>|string|null>
     */
    protected function features(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): array => array_values(array_filter(
                array_map(trim(...), explode('|', (string) $value)),
                fn (string $feature): bool => $feature !== '',
            )),
            set: fn (array|string|null $value): string => is_array($value)
                ? implode('|', array_filter(array_map(trim(...), $value), fn (string $feature): bool => $feature !== ''))
                : (string) $value,
        );
    }

    /**
     * Whether the product links to a live site.
     */
    public function isLive(): bool
    {
        return filled($this->link);
    }

    /**
     * Whether the product's image file exists, in public/img or in uploaded storage.
     */
    public function hasImage(): bool
    {
        return filled($this->img) && ResponsiveImage::exists($this->img);
    }

    /**
     * Which kind of price the product has: variable, yearly, free, one_time or monthly.
     */
    public function priceKind(): string
    {
        if ($this->one_time_price == -1) {
            return 'variable';
        }

        if (! $this->monthly_price) {
            return $this->yearly_price !== null ? 'yearly' : 'free';
        }

        return $this->one_time_price !== null ? 'one_time' : 'monthly';
    }

    /**
     * The product's price as shown on its card and detail page.
     */
    public function priceLabel(): string
    {
        return match ($this->priceKind()) {
            'variable' => 'Variable costs',
            'yearly' => '£'.str_replace('.00', '', number_format($this->yearly_price, 2)).' per year',
            'free' => 'Free',
            'one_time' => '£'.number_format($this->one_time_price, 2),
            'monthly' => '£'.number_format($this->monthly_price, 2).' / month',
        };
    }
}
