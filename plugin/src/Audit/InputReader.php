<?php
declare(strict_types=1);

namespace Webs\Plugin\Console\SeoInspector\Audit;

final class InputReader
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    public static function read(string $path): string
    {
        if ($path === '-') {
            $stream = STDIN;
        } else {
            if (str_contains($path, '://') || str_contains($path, "\0") || !is_file($path) || !is_readable($path)) {
                throw new \InvalidArgumentException('Use a readable regular local HTML file or - for stdin.');
            }
            $stream = @fopen($path, 'rb');
            if ($stream === false) {
                throw new \InvalidArgumentException('Cannot open input file.');
            }
        }
        try {
            $data = stream_get_contents($stream, self::MAX_BYTES + 1);
            if ($data === false || trim($data) === '' || strlen($data) > self::MAX_BYTES) {
                throw new \InvalidArgumentException('Input must be nonempty and no larger than 5 MiB.');
            }
            if (preg_match('//u', $data) !== 1 || str_contains($data, "\0")) {
                throw new \InvalidArgumentException('Input must be UTF-8 text, not a binary file.');
            }
            return $data;
        } finally {
            if ($path !== '-') {
                fclose($stream);
            }
        }
    }
}
