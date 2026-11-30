<?php

namespace App\Models;

use App\Enums\PageEventName;
use Database\Factories\PageEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PageEvent extends Model
{
    /** @use HasFactory<PageEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'date',
        'visitor_hash',
        'name',
        'target',
        'path',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => PageEventName::class,
        ];
    }

    /**
     * Record an anonymous event for the visitor behind a request, keyed by the same daily hash as visits.
     */
    public static function record(Request $request, PageEventName $name, ?string $target, string $path): self
    {
        return self::query()->create([
            'date' => PageVisit::today(),
            'visitor_hash' => PageVisit::visitorHash((string) $request->ip(), (string) $request->userAgent()),
            'name' => $name,
            'target' => $target,
            'path' => $path,
        ]);
    }
}
