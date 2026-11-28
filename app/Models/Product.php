<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'features',
        'default',
        'monthly_price',
        'yearly_price',
        'one_time_price',
        'active',
        'img',
        'link',
    ];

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
     * The pipe-delimited features column as a list, without empty entries.
     *
     * @return Attribute<list<string>, never>
     */
    protected function features(): Attribute
    {
        return Attribute::get(fn (?string $value): array => array_values(array_filter(
            array_map(trim(...), explode('|', (string) $value)),
            fn (string $feature): bool => $feature !== '',
        )));
    }
}
