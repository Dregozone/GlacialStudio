<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;

class InsightFeedController extends Controller
{
    /**
     * The RSS 2.0 feed of the 20 newest published insights.
     */
    public function __invoke(): Response
    {
        $posts = Post::query()->published()->latestPublished()->limit(20)->get();

        return response()
            ->view('feeds.insights', ['posts' => $posts])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
