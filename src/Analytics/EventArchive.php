<?php

namespace NiekPH\LaravelVisitorTracking\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use NiekPH\LaravelVisitorTracking\VisitorTracking;
use RuntimeException;

/**
 * Writes the events of one month to a gzipped CSV on a private disk before the month is deleted. The
 * archive is anonymous: a visitor is a number that only means something within that file, and a url
 * keeps its path without the query string.
 */
class EventArchive
{
    public static function pathFor(CarbonImmutable $month): string
    {
        return trim((string) config('visitor-tracking.analytics.archive_path', 'visitor-events'), '/').'/'.$month->format('Y-m').'.csv.gz';
    }

    /**
     * @return array{path: string, events: int}
     */
    public function export(CarbonImmutable $month, string $disk): array
    {
        [$from, $to] = Retention::range($month);
        $file = tempnam(sys_get_temp_dir(), 'visitor-events-');

        throw_if($file === false, RuntimeException::class, 'No temporary file for the archive.');

        $events = 0;
        $visitors = [];

        try {
            $csv = fopen('compress.zlib://'.$file, 'wb');

            throw_if($csv === false, RuntimeException::class, "Cannot write the archive to {$file}.");

            fputcsv($csv, ['visitor', 'name', 'path', 'data', 'created_at'], escape: '');

            VisitorTracking::$eventModel::query()->toBase()
                ->select(['id', 'visitor_id', 'name', 'url', 'data', 'created_at'])
                ->where('created_at', '>=', $from)
                ->where('created_at', '<', $to)
                ->lazyById(5000)
                ->each(function (object $event) use ($csv, &$events, &$visitors): void {
                    $visitors[$event->visitor_id] ??= count($visitors) + 1;

                    fputcsv($csv, [
                        $visitors[$event->visitor_id],
                        $event->name,
                        $event->url !== null ? (parse_url((string) $event->url, PHP_URL_PATH) ?: '/') : null,
                        $event->data,
                        $event->created_at,
                    ], escape: '');

                    $events++;
                });

            fclose($csv);

            $path = self::pathFor($month);
            $stream = fopen($file, 'rb');

            throw_if($stream === false || ! Storage::disk($disk)->writeStream($path, $stream), RuntimeException::class, "Cannot store the archive {$path} on the disk {$disk}.");

            if (is_resource($stream)) {
                fclose($stream);
            }

            return ['path' => $path, 'events' => $events];
        } finally {
            File::delete($file);
        }
    }
}
