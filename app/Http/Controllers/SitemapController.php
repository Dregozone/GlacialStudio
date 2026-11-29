<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Public pages listed in the sitemap: route name => date the page last changed (Y-m-d).
     * Add a new public page here; leave out admin, API, honeypot and utility routes.
     *
     * @var array<string, string>
     */
    public const PAGES = [
        'home' => '2026-11-28',
        'meet-the-owner' => '2026-11-28',
        'privacy-policy' => '2026-11-28',
        'terms-of-service' => '2026-11-28',
    ];

    /**
     * Render the XML sitemap of public pages.
     */
    public function __invoke(): Response
    {
        $entries = collect(self::PAGES)
            ->map(fn (string $lastModified, string $routeName): array => [
                'loc' => route($routeName),
                'lastmod' => $lastModified,
            ])
            ->values();

        return response()
            ->view('sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
