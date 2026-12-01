<?php

namespace App\Support;

use App\Enums\BudgetBand;
use App\Enums\ProjectTimeline;
use App\Enums\ProjectType;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Cleans and validates contact form input, shared by the Livewire contact
 * component and the no-JavaScript FormController fallback.
 */
class ContactInputSanitizer
{
    public const MAX_MESSAGE_LENGTH = 5000;

    /**
     * Every field the contact form submits and saves.
     *
     * @var list<string>
     */
    public const FIELDS = ['name', 'email', 'message', 'project_type', 'budget', 'timeline', 'referral_source'];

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
     * Sanitise the optional qualifying fields, turning blanks into null.
     *
     * @return array{project_type: ?string, budget: ?string, timeline: ?string, referral_source: ?string}
     */
    public function sanitizeQualifiers(mixed $projectType, mixed $budget, mixed $timeline, mixed $referralSource): array
    {
        return array_map(
            fn (string $value): ?string => $value === '' ? null : $value,
            [
                'project_type' => $this->clean($projectType),
                'budget' => $this->clean($budget),
                'timeline' => $this->clean($timeline),
                'referral_source' => Str::squish($this->clean($referralSource)),
            ],
        );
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
     * @return array<string, list<string|Enum>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:'.self::MAX_MESSAGE_LENGTH],
            'project_type' => ['nullable', Rule::enum(ProjectType::class)],
            'budget' => ['nullable', Rule::enum(BudgetBand::class)],
            'timeline' => ['nullable', Rule::enum(ProjectTimeline::class)],
            'referral_source' => ['nullable', 'string', 'max:255'],
        ];
    }
}
