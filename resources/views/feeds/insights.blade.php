{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>Glacial Studio Insights</title>
        <link>{{ route('insights.index') }}</link>
        <description>Practical notes on websites, web applications and software for UK small businesses, from Glacial Studio.</description>
        <language>en-gb</language>
        <atom:link href="{{ route('insights.feed') }}" rel="self" type="application/rss+xml" />
        @if ($posts->isNotEmpty())
            <lastBuildDate>{{ $posts->first()->published_at->toRssString() }}</lastBuildDate>
        @endif
@foreach ($posts as $post)
        <item>
            <title>{{ $post->title }}</title>
            <link>{{ route('insights.show', $post) }}</link>
            <guid isPermaLink="true">{{ route('insights.show', $post) }}</guid>
            <pubDate>{{ $post->published_at->toRssString() }}</pubDate>
            <description>{{ $post->summary() }}</description>
        </item>
@endforeach
    </channel>
</rss>
