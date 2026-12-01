<?php

namespace App\Models;

use App\Enums\BudgetBand;
use App\Enums\ProjectTimeline;
use App\Enums\ProjectType;
use App\Observers\ContactMessageObserver;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(ContactMessageObserver::class)]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    public const STATUS_NEW = 'new';

    public const STATUS_ACTIONED = 'actioned';

    public const STATUS_IGNORED = 'ignored';

    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_ACTIONED,
        self::STATUS_IGNORED,
    ];

    protected $fillable = [
        'name',
        'email',
        'message',
        'project_type',
        'budget',
        'timeline',
        'referral_source',
        'status',
    ];

    protected $attributes = [
        'status' => self::STATUS_NEW,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'project_type' => ProjectType::class,
            'budget' => BudgetBand::class,
            'timeline' => ProjectTimeline::class,
        ];
    }

    /**
     * The qualifying answers that were given, as label => answer.
     *
     * @return array<string, string>
     */
    public function qualifyingDetails(): array
    {
        return array_filter([
            'Project type' => $this->project_type?->label(),
            'Budget' => $this->budget?->label(),
            'Timeline' => $this->timeline?->label(),
            'Heard about Glacial Studio' => $this->referral_source,
        ], fn (?string $answer): bool => filled($answer));
    }
}
