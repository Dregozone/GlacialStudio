<?php

namespace App\Models;

use Database\Factories\ContentImageFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An image uploaded in the admin, kept base64-encoded in the database so it survives redeploys.
 *
 * Content rows point at one with a reference such as "db:12" in their image column.
 */
class ContentImage extends Model
{
    /** @use HasFactory<ContentImageFactory> */
    use HasFactory;

    /**
     * What an image column's value starts with when it points at a stored image.
     */
    public const REFERENCE_PREFIX = 'db:';

    protected $fillable = [
        'mime_type',
        'width',
        'height',
        'data',
        'webp_width',
        'webp_height',
        'webp_data',
    ];

    protected $hidden = [
        'data',
        'webp_data',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'webp_width' => 'integer',
            'webp_height' => 'integer',
        ];
    }

    /**
     * Only the columns needed to describe the image, leaving out the encoded data.
     */
    #[Scope]
    protected function withoutData(Builder $query): void
    {
        $query->select(['id', 'mime_type', 'width', 'height', 'webp_width', 'webp_height', 'updated_at']);
    }

    /**
     * The value an image column stores to point at this image.
     */
    public function reference(): string
    {
        return self::REFERENCE_PREFIX.$this->getKey();
    }

    /**
     * Whether a smaller WebP copy was made.
     */
    public function hasWebp(): bool
    {
        return $this->webp_width !== null;
    }

    /**
     * Whether an image column's value points at a stored image.
     */
    public static function isReference(?string $value): bool
    {
        return is_string($value) && preg_match('/^'.preg_quote(self::REFERENCE_PREFIX, '/').'\d+$/', $value) === 1;
    }

    /**
     * The stored image's id from an image column's value, or null when it isn't a reference.
     */
    public static function idFromReference(?string $value): ?int
    {
        return self::isReference($value) ? (int) substr((string) $value, strlen(self::REFERENCE_PREFIX)) : null;
    }
}
