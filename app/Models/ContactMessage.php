<?php

namespace App\Models;

use App\Enums\BudgetBand;
use App\Enums\ProjectTimeline;
use App\Enums\ProjectType;
use App\Observers\ContactMessageObserver;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
        'notes',
        'follow_up_on',
        'replied_at',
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
            'follow_up_on' => 'date',
            'replied_at' => 'datetime',
        ];
    }

    /**
     * Today's date where the owner is (the same zone the visit stats use).
     */
    public static function today(): string
    {
        return now(config('visits.timezone'))->toDateString();
    }

    /**
     * Messages whose follow-up date has come and that haven't been replied to since it was set (and aren't ignored).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function followUpDue(Builder $query): void
    {
        $query->whereNotNull('follow_up_on')
            ->whereDate('follow_up_on', '<=', self::today())
            ->where('status', '!=', self::STATUS_IGNORED)
            ->where(function (Builder $query): void {
                $query->whereNull('replied_at')->orWhereColumn('replied_at', '<', 'follow_up_on');
            });
    }

    /**
     * Whether this message needs following up today (see the followUpDue scope).
     */
    public function isFollowUpDue(): bool
    {
        return $this->follow_up_on !== null
            && $this->follow_up_on->toDateString() <= self::today()
            && $this->status !== self::STATUS_IGNORED
            && ($this->replied_at === null || $this->replied_at->lessThan($this->follow_up_on));
    }

    /**
     * A mailto: link to reply to the sender, with the subject filled in.
     */
    public function replyMailto(): string
    {
        return 'mailto:'.$this->email.'?subject='.rawurlencode('Re: your enquiry to Glacial Studio');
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
