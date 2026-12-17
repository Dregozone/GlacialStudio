<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\DailyVisitTotal;
use App\Models\PageEvent;
use App\Models\PageVisit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StatsController extends Controller
{
    /**
     * Daily counts for the heartbeat, for the given date or yesterday by default. follow_ups_due is always as of today.
     */
    public function daily(Request $request): JsonResponse
    {
        $statsToken = config('services.stats.token');

        abort_if(blank($statsToken), 404);

        if (! is_string($request->bearerToken()) || ! hash_equals($statsToken, $request->bearerToken())) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $timezone = config('visits.timezone');
        $date = $validated['date'] ?? now($timezone)->subDay()->toDateString();
        $startOfDay = Carbon::parse($date, $timezone)->startOfDay();

        return response()->json([
            'app' => 'Glacial Studio',
            'date' => $date,
            'contact_messages' => ContactMessage::query()
                ->where('created_at', '>=', $startOfDay->copy()->setTimezone(config('app.timezone')))
                ->where('created_at', '<', $startOfDay->copy()->addDay()->setTimezone(config('app.timezone')))
                ->count(),
            'visits' => $this->visitCounts($date),
            'events' => $this->eventCounts($date),
            'referrers' => $this->topReferrers($date),
            'follow_ups_due' => ContactMessage::query()->followUpDue()->count(),
        ]);
    }

    /**
     * Event counts for the day, per name and per name and target.
     *
     * @return array{totals: array<string, int>, targets: array<string, array<string, int>>}
     */
    private function eventCounts(string $date): array
    {
        $rows = PageEvent::query()
            ->where('date', $date)
            ->selectRaw('name, target, count(*) as total')
            ->groupBy('name', 'target')
            ->orderBy('name')
            ->orderByDesc('total')
            ->toBase()
            ->get();

        $totals = [];
        $targets = [];

        foreach ($rows as $row) {
            $totals[$row->name] = ($totals[$row->name] ?? 0) + (int) $row->total;

            if ($row->target !== null) {
                $targets[$row->name][$row->target] = (int) $row->total;
            }
        }

        return ['totals' => $totals, 'targets' => $targets];
    }

    /**
     * The ten sites that sent the most visits that day.
     *
     * @return list<array{host: string, visits: int}>
     */
    private function topReferrers(string $date): array
    {
        return PageVisit::query()
            ->where('date', $date)
            ->whereNotNull('referrer_host')
            ->selectRaw('referrer_host, count(*) as visits')
            ->groupBy('referrer_host')
            ->orderByDesc('visits')
            ->orderBy('referrer_host')
            ->limit(10)
            ->toBase()
            ->get()
            ->map(fn (object $row): array => ['host' => $row->referrer_host, 'visits' => (int) $row->visits])
            ->all();
    }

    /**
     * @return array{human: int, unique: int}
     */
    private function visitCounts(string $date): array
    {
        $total = DailyVisitTotal::query()->firstWhere('date', $date);

        if ($total !== null) {
            return [
                'human' => $total->human_visits,
                'unique' => $total->unique_visitors,
            ];
        }

        return [
            'human' => PageVisit::query()->where('date', $date)->count(),
            'unique' => PageVisit::query()->where('date', $date)->distinct()->count('visitor_hash'),
        ];
    }
}
