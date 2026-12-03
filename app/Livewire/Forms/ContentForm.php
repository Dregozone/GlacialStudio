<?php

namespace App\Livewire\Forms;

use App\Support\ContentImageStore;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

/**
 * Shared parts of the admin content forms: the main image and repeatable list fields.
 */
abstract class ContentForm extends Form
{
    /**
     * Largest image upload allowed, in kilobytes.
     */
    public const MAX_IMAGE_KILOBYTES = 2048;

    /**
     * The stored image path: a file in public/img or an upload on the public disk.
     */
    public ?string $img = null;

    /**
     * A newly chosen image, replacing $img when saved.
     */
    public ?TemporaryUploadedFile $image = null;

    /**
     * Whether a row must have an image.
     */
    protected bool $imageRequired = false;

    /**
     * The folder under img/ uploads are stored in.
     */
    abstract protected function imageFolder(): string;

    /**
     * The blank row each repeatable field starts a new entry with.
     *
     * @return array<string, string|array<string, string>>
     */
    abstract public function repeatableFields(): array;

    /**
     * Validation rules for the image upload.
     *
     * @return array<string, list<mixed>>
     */
    protected function imageRules(): array
    {
        return [
            'img' => ['nullable', 'string', 'max:255'],
            'image' => [
                Rule::requiredIf(fn (): bool => $this->imageRequired && blank($this->img)),
                'nullable',
                'image',
                'max:'.self::MAX_IMAGE_KILOBYTES,
            ],
        ];
    }

    /**
     * Add a blank entry to a repeatable field.
     */
    public function addRow(string $field): void
    {
        abort_unless(array_key_exists($field, $this->repeatableFields()), 404);

        $this->{$field}[] = $this->repeatableFields()[$field];
    }

    /**
     * Remove an entry from a repeatable field.
     */
    public function removeRow(string $field, int $index): void
    {
        abort_unless(array_key_exists($field, $this->repeatableFields()), 404);

        $rows = $this->{$field};
        unset($rows[$index]);
        $this->{$field} = array_values($rows);
    }

    /**
     * Store a newly chosen image, delete the one it replaces, and return the path to save.
     */
    protected function resolveImage(): ?string
    {
        if ($this->image === null) {
            return $this->img;
        }

        $previousImage = $this->img;
        $this->img = ContentImageStore::store($this->image, $this->imageFolder());
        $this->image = null;

        if ($previousImage !== $this->img) {
            ContentImageStore::delete($previousImage);
        }

        return $this->img;
    }

    /**
     * Trimmed, non-empty strings from a repeatable text field.
     *
     * @param  array<int, mixed>  $values
     * @return list<string>
     */
    protected function filledStrings(array $values): array
    {
        return array_values(array_filter(array_map(fn (mixed $value): string => trim((string) $value), $values), fn (string $value): bool => $value !== ''));
    }

    /**
     * Rows of a repeatable group field with at least one value filled in.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array<string, string>>
     */
    protected function filledRows(array $rows): array
    {
        $kept = [];

        foreach ($rows as $row) {
            $row = array_map(fn (mixed $value): string => trim((string) $value), $row);

            if (array_filter($row, fn (string $value): bool => $value !== '') !== []) {
                $kept[] = $row;
            }
        }

        return $kept;
    }

    /**
     * A price input as a number, or null when left blank.
     */
    protected function price(string|int|float|null $value): ?float
    {
        return blank($value) ? null : (float) $value;
    }
}
