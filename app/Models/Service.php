<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default' => 'boolean',
            'active' => 'boolean',
            'order' => 'integer',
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
}
