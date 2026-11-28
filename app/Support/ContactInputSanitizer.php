<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Cleans and validates contact form input, shared by the Livewire contact
 * component and the no-JavaScript FormController fallback.
 */
class ContactInputSanitizer
{
    public const MAX_MESSAGE_LENGTH = 5000;

    /**
     * Sanitise the name, email and message fields.
     *
     * @return array{name: string, email: string, message: string}
     */
    public function sanitize(mixed $name, mixed $email, mixed $message): array
    {
        return [
            'name' => Str::squish($this->clean($name)),
            'email' => Str::lower($this->clean($email)),
            'message' => $this->clean($message),
        ];
    }

    /**
     * Strip script and style blocks, then any remaining tags, and trim the result.
     */
    public function clean(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $withoutEmbeddedScripts = $value;

        do {
            $currentValue = $withoutEmbeddedScripts;
            $withoutEmbeddedScripts = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $currentValue) ?? $currentValue;
        } while ($withoutEmbeddedScripts !== $currentValue);

        return trim(strip_tags($withoutEmbeddedScripts));
    }

    /**
     * The validation rules for the contact form.
     *
     * @return array{name: list<string>, email: list<string>, message: list<string>}
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:'.self::MAX_MESSAGE_LENGTH],
        ];
    }
}
