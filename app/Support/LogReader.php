<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Reads Laravel's log files in storage/logs for the Application log page.
 * Only files in that folder are listed, a file is chosen by its exact name
 * from that list (no paths), and at most the last few megabytes are parsed.
 * One-time codes that the local drivers write to the log are hidden.
 */
class LogReader
{
    public const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    private const MAX_BYTES = 4 * 1024 * 1024;

    private const HEAD = '/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:[+-]\d{2}:?\d{2})?)\] ([\w-]+)\.([A-Z]+): /m';

    /** @return Collection<int, array{name: string, size: int, modified: int}> newest first */
    public function files(): Collection
    {
        return collect(glob(storage_path('logs/*.log')) ?: [])
            ->filter(fn ($p) => is_file($p) && is_readable($p))
            ->map(fn ($p) => ['name' => basename($p), 'size' => filesize($p), 'modified' => filemtime($p)])
            ->sortByDesc('modified')
            ->values();
    }

    /** The requested file if it exists in the list, otherwise the newest one. */
    public function resolve(?string $name): ?array
    {
        $files = $this->files();

        return $files->firstWhere('name', $name) ?? $files->first();
    }

    /** @return array{entries: Collection, truncated: bool} newest entry first */
    public function entries(string $name): array
    {
        $path = storage_path('logs/'.basename($name));
        $size = filesize($path) ?: 0;
        $truncated = $size > self::MAX_BYTES;

        $fh = fopen($path, 'rb');
        if ($truncated) {
            fseek($fh, -self::MAX_BYTES, SEEK_END);
        }
        $raw = stream_get_contents($fh) ?: '';
        fclose($fh);

        preg_match_all(self::HEAD, $raw, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        $entries = [];
        foreach ($m as $i => $match) {
            $start = $match[0][1] + strlen($match[0][0]);
            $end = isset($m[$i + 1]) ? $m[$i + 1][0][1] : strlen($raw);
            $body = rtrim(substr($raw, $start, $end - $start));

            [$message, $details] = array_pad(explode("\n", $body, 2), 2, '');

            // Keep the headline short: the context JSON of exceptions goes to the details.
            if (($cut = strpos($message, ' {"exception":')) !== false) {
                $details = ltrim(substr($message, $cut + 1)."\n".$details);
                $message = substr($message, 0, $cut);
            }
            [$message, $details] = $this->redact($message, $details);

            $entries[] = [
                'time' => $match[1][0],
                'env' => $match[2][0],
                'level' => strtolower($match[3][0]),
                'message' => Str::limit($message, 500),
                'details' => Str::limit($details, 20000, "\n… (cut)"),
            ];
        }

        return ['entries' => collect(array_reverse($entries)), 'truncated' => $truncated];
    }

    /** Hide one-time codes and activation links written by the local WhatsApp "log" driver and the "log" mailer. */
    private function redact(string $message, string $details): array
    {
        $message = preg_replace('/(NOT SENT\] to \*{4}\d{4}: )(?!.*\/activate\/)\S+/', '$1••••', $message);
        // Activation links let anyone set the password: never show the token.
        $message = preg_replace('#(/activate/)[A-Za-z0-9]{40}#', '$1••••', $message);

        if (Str::contains($message.$details, ['verification code', 'Verification code'])) {
            $message = preg_replace('/\b[2-9A-Z]{4}( is your .*verification code)/', '••••$1', $message);
            $details = $details === '' ? '' : '[Email content hidden: it contains a one-time code.]';
        }

        return [$message, $details];
    }
}
