<?php

// Streams private movie files to authorised users. Supports HTTP Range requests (206 partial content) so HTML5 <video> can seek and previews load fast.

namespace App\Modules\MovieNight\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams private movie files to authorised users with HTTP Range support
 * (needed by HTML5 <video> for seeking and previews).
 */
class StreamController extends Controller
{
    /**
     * Small preview used by catalog cards (public movies / authorised users).
     */
    public function preview(Request $request, Movie $movie): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->can('view', $movie), 404);
        abort_if($movie->video_path === null, 404);

        return $this->stream($request, $movie->video_path, $movie->slug.'.mp4');
    }

    /**
     * Full video stream for a watch room (room members only).
     */
    public function room(Request $request, WatchRoom $watchRoom): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->can('view', $watchRoom), 404);

        $watchRoom->loadMissing('movie');
        $path = $watchRoom->movie->video_path;

        abort_if($path === null, 404);

        return $this->stream($request, $path, $watchRoom->movie->slug.'.mp4');
    }

    protected function stream(Request $request, string $path, string $filename): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        $size = $disk->size($path);
        $detectedMime = $disk->mimeType($path);
        $mime = is_string($detectedMime) && $detectedMime !== '' ? $detectedMime : 'video/mp4';

        // By default we send the whole file (200 OK). If the browser asks for
        // a byte range (header "Range: bytes=0-1023"), we send just that slice
        // with status 206. HTML5 video uses this all the time: to show the
        // first frame, to seek (drag the timeline) and to resume after buffering.
        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;

        $range = $request->header('Range');

        if (is_string($range) && preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $matches) === 1 && ($matches[1] !== '' || $matches[2] !== '')) {
            if ($matches[1] === '') {
                // "bytes=-500" means: the last 500 bytes.
                $suffix = (int) $matches[2];
                $start = max(0, $size - $suffix);
                $end = $size - 1;
            } else {
                // "bytes=1000-" = from 1000 to the end; "bytes=0-99" = first 100 bytes.
                $start = (int) $matches[1];
                $end = $matches[2] !== '' ? min((int) $matches[2], $size - 1) : $size - 1;
            }

            abort_if($start > $end || $start >= $size, 416);

            $status = 206;
        }

        $length = $end - $start + 1;

        $headers = [
            'Content-Type' => $mime,
            'Content-Length' => (string) $length,
            'Accept-Ranges' => 'bytes',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=600',
        ];

        if ($status === 206) {
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        // response()->stream() runs this closure later, sending the bytes in
        // small chunks (64 KB) instead of loading a huge video into memory.
        return response()->stream(function () use ($disk, $path, $start, $length): void {
            $stream = $disk->readStream($path);

            if (! is_resource($stream)) {
                return;
            }

            // Jump to the requested byte and send exactly $length bytes.
            fseek($stream, $start);
            $remaining = $length;

            while ($remaining > 0 && ! feof($stream)) {
                $chunk = fread($stream, (int) min(65536, $remaining));

                if ($chunk === false || $chunk === '') {
                    break;
                }

                echo $chunk;
                $remaining -= strlen($chunk);

                if (connection_aborted() !== 0) {
                    break;
                }
            }

            fclose($stream);
        }, $status, $headers);
    }
}
