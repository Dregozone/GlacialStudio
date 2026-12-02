<?php

namespace App\Livewire\Forms;

use App\Enums\ProductAudience;
use App\Models\Product;
use App\Support\ContentImageStore;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ProductForm extends ContentForm
{
    public ?Product $product = null;

    public string $name = '';

    public string $slug = '';

    public string $audience = 'consumer';

    public string $description = '';

    public ?string $tagline = null;

    public ?string $long_description = null;

    /** @var list<string> */
    public array $features = [''];

    /** @var list<array{title: string, description: string}> */
    public array $highlights = [];

    /** @var list<array{question: string, answer: string}> */
    public array $faq = [];

    /** @var list<array{img: string, alt: string}> */
    public array $screenshots = [];

    /**
     * Newly chosen screenshot images, keyed by their row in $screenshots.
     *
     * @var array<int, TemporaryUploadedFile|null>
     */
    public array $screenshotUploads = [];

    public ?string $cta_label = null;

    public ?string $monthly_price = null;

    public ?string $yearly_price = null;

    public ?string $one_time_price = null;

    public ?string $link = null;

    public bool $demo_request = false;

    public bool $default = false;

    public bool $active = true;

    /**
     * Fill the form from an existing product.
     */
    public function setProduct(Product $product): void
    {
        $this->product = $product;
        $this->name = $product->name;
        $this->slug = (string) $product->slug;
        $this->audience = $product->audience->value;
        $this->description = $product->description;
        $this->tagline = $product->tagline;
        $this->long_description = $product->long_description;
        $this->features = $product->features ?: [''];
        $this->highlights = $this->rowsWith($product->highlights ?? [], ['title', 'description']);
        $this->faq = $this->rowsWith($product->faq ?? [], ['question', 'answer']);
        $this->screenshots = $this->rowsWith($product->screenshots ?? [], ['img', 'alt']);
        $this->cta_label = $product->cta_label;
        $this->monthly_price = $product->monthly_price === null ? null : (string) $product->monthly_price;
        $this->yearly_price = $product->yearly_price === null ? null : (string) $product->yearly_price;
        $this->one_time_price = $product->one_time_price === null ? null : (string) $product->one_time_price;
        $this->link = $product->link;
        $this->demo_request = (bool) $product->demo_request;
        $this->default = (bool) $product->default;
        $this->active = (bool) $product->active;
        $this->img = $product->img;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique('products', 'slug')->ignore($this->product?->id)],
            'audience' => ['required', Rule::enum(ProductAudience::class)],
            'description' => ['required', 'string', 'max:2000'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'long_description' => ['nullable', 'string', 'max:10000'],
            'features' => ['array', 'max:20'],
            'features.*' => ['nullable', 'string', 'max:255', 'not_regex:/\|/'],
            'highlights' => ['array', 'max:12'],
            'highlights.*.title' => ['nullable', 'string', 'max:255'],
            'highlights.*.description' => ['nullable', 'string', 'max:1000'],
            'faq' => ['array', 'max:20'],
            'faq.*.question' => ['nullable', 'string', 'max:255'],
            'faq.*.answer' => ['nullable', 'string', 'max:2000'],
            'screenshots' => ['array', 'max:12'],
            'screenshots.*.img' => ['nullable', 'string', 'max:255'],
            'screenshots.*.alt' => ['nullable', 'string', 'max:255'],
            'screenshotUploads.*' => ['nullable', 'image', 'max:'.self::MAX_IMAGE_KILOBYTES],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'monthly_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'yearly_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'one_time_price' => ['nullable', 'numeric', 'min:-1', 'max:1000000'],
            'link' => ['nullable', 'url:http,https', 'max:255'],
            'demo_request' => ['boolean'],
            'default' => ['boolean'],
            'active' => ['boolean'],
            ...$this->imageRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'image.required' => 'Choose an image.',
            'features.*.not_regex' => 'A feature can\'t contain a | character.',
            'screenshotUploads.*.image' => 'Each screenshot must be an image.',
            'screenshotUploads.*.max' => 'Each screenshot must be 2 MB or smaller.',
        ];
    }

    public function repeatableFields(): array
    {
        return [
            'features' => '',
            'highlights' => ['title' => '', 'description' => ''],
            'faq' => ['question' => '', 'answer' => ''],
            'screenshots' => ['img' => '', 'alt' => ''],
        ];
    }

    /**
     * Remove an entry, keeping screenshot uploads lined up with their rows.
     */
    public function removeRow(string $field, int $index): void
    {
        parent::removeRow($field, $index);

        if ($field === 'screenshots') {
            $uploads = $this->screenshotUploads;
            unset($uploads[$index]);
            $this->screenshotUploads = array_values($uploads);
        }
    }

    protected function imageFolder(): string
    {
        return 'products';
    }

    /**
     * Validate and save the product, creating it when new.
     */
    public function save(): Product
    {
        $this->validate();

        $previousScreenshotImages = array_column($this->product?->screenshots ?? [], 'img');

        $attributes = [
            'name' => trim($this->name),
            'audience' => $this->audience,
            'description' => trim($this->description),
            'tagline' => blank($this->tagline) ? null : trim($this->tagline),
            'long_description' => blank($this->long_description) ? null : trim($this->long_description),
            'features' => $this->filledStrings($this->features),
            'highlights' => $this->filledRows($this->highlights) ?: null,
            'faq' => $this->filledRows($this->faq) ?: null,
            'screenshots' => $this->resolveScreenshots() ?: null,
            'cta_label' => blank($this->cta_label) ? null : trim($this->cta_label),
            'monthly_price' => $this->price($this->monthly_price),
            'yearly_price' => $this->price($this->yearly_price),
            'one_time_price' => $this->price($this->one_time_price),
            'link' => blank($this->link) ? null : $this->link,
            'demo_request' => $this->demo_request,
            'default' => $this->default,
            'active' => $this->active,
            'img' => $this->resolveImage(),
        ];

        if (filled($this->slug)) {
            $attributes['slug'] = $this->slug;
        }

        if ($this->product === null) {
            $attributes['order'] = (int) Product::query()->max('order') + 1;
            $this->product = Product::query()->create($attributes);
        } else {
            $this->product->update($attributes);
        }

        foreach (array_diff($previousScreenshotImages, array_column($attributes['screenshots'] ?? [], 'img')) as $removedImage) {
            ContentImageStore::delete($removedImage);
        }

        $this->slug = (string) $this->product->slug;
        $this->screenshots = $attributes['screenshots'] ?? [];

        return $this->product;
    }

    /**
     * Store newly chosen screenshots and drop rows without an image.
     *
     * @return list<array{img: string, alt: string}>
     */
    private function resolveScreenshots(): array
    {
        $screenshots = [];

        foreach ($this->screenshots as $index => $screenshot) {
            $upload = $this->screenshotUploads[$index] ?? null;
            $imagePath = trim((string) ($screenshot['img'] ?? ''));

            if ($upload instanceof TemporaryUploadedFile) {
                $imagePath = ContentImageStore::store($upload, 'products/screenshots');
            }

            if ($imagePath !== '') {
                $screenshots[] = ['img' => $imagePath, 'alt' => trim((string) ($screenshot['alt'] ?? ''))];
            }
        }

        $this->screenshotUploads = [];

        return $screenshots;
    }

    /**
     * Stored list rows with every expected key present, for binding to inputs.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  list<string>  $keys
     * @return list<array<string, string>>
     */
    private function rowsWith(array $rows, array $keys): array
    {
        return array_values(array_map(
            fn (array $row): array => array_combine($keys, array_map(fn (string $key): string => (string) ($row[$key] ?? ''), $keys)),
            $rows,
        ));
    }
}
