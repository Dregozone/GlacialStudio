<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    /**
     * Add one inactive example post, so the owner can see the Markdown format. It never shows on the site.
     */
    public function run(): void
    {
        Post::query()->firstOrCreate(['slug' => 'example-post'], [
            'title' => 'Example post (inactive)',
            'excerpt' => 'A short summary shown on the insights list, the homepage and in search results.',
            'body' => <<<'MARKDOWN'
                This is an example post. It is **inactive**, so it never appears on the site.

                ## Writing a post

                The body is written in Markdown:

                - Use `##` for section headings (the title is the page's only top-level heading)
                - Wrap words in `**` for **bold** and `_` for _italics_
                - Links look like [this](https://glacialstudio.co.uk)

                Raw HTML is stripped when the post is shown.

                ## Publishing

                Set `active` to true and give the post a `published_at` date. Posts with a date in the future
                appear once that date has passed.
                MARKDOWN,
            'published_at' => null,
            'active' => false,
        ]);
    }
}
