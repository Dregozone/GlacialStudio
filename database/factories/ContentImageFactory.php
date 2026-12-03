<?php

namespace Database\Factories;

use App\Models\ContentImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentImage>
 */
class ContentImageFactory extends Factory
{
    /**
     * A 1x1 transparent PNG.
     */
    private const PIXEL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mime_type' => 'image/png',
            'width' => 1,
            'height' => 1,
            'data' => self::PIXEL_PNG,
            'webp_width' => null,
            'webp_height' => null,
            'webp_data' => null,
        ];
    }
}
