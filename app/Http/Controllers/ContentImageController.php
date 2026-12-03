<?php

namespace App\Http\Controllers;

use App\Models\ContentImage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ContentImageController extends Controller
{
    /**
     * Serve an image uploaded in the admin, or its WebP copy, from the database.
     *
     * Stored images never change (a new upload is a new row), so browsers may cache them for a year.
     */
    public function __invoke(Request $request, ContentImage $contentImage, string $format): Response
    {
        $isWebp = $format === 'webp';

        abort_if($isWebp && ! $contentImage->hasWebp(), 404);

        $etag = '"'.$contentImage->getKey().'-'.$format.'"';

        if (in_array($etag, $request->getETags(), true)) {
            return response('', 304)->setEtag($etag)->setPublic();
        }

        $contents = base64_decode((string) ($isWebp ? $contentImage->webp_data : $contentImage->data), true);

        abort_if($contents === false, 404);

        return response($contents, 200, [
            'Content-Type' => $isWebp ? 'image/webp' : $contentImage->mime_type,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
            'ETag' => $etag,
        ]);
    }
}
