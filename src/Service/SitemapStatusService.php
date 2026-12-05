<?php
declare(strict_types=1);

namespace CakeStart\Service;

class SitemapStatusService
{
    public function read(string $directory): array
    {
        $directory = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR;
        $path = $directory . 'sitemap.xml';
        $status = ['exists' => is_file($path), 'modified' => null, 'urls' => null, 'files' => null];
        if (!$status['exists']) return $status;

        $root = $this->inspect($path);
        if ($root === null) return $status;
        $status['modified'] = $root['modified'];
        if ($root['type'] === 'urlset') {
            $status['urls'] = $root['urls'];
            $status['files'] = 1;
            return $status;
        }

        $urls = 0;
        foreach ($root['chunks'] as $name) {
            $chunk = $this->inspect($directory . $name);
            if ($chunk === null || $chunk['type'] !== 'urlset') return $status;
            $urls += $chunk['urls'];
        }
        $status['urls'] = $urls;
        $status['files'] = count($root['chunks']) + 1;
        return $status;
    }

    // Read only the line-oriented XML format published by SitemapService.
    private function inspect(string $path): ?array
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) return null;
        try {
            $stat = fstat($handle);
            $type = null;
            $closed = false;
            $urls = 0;
            $chunks = [];
            while (($line = fgets($handle, 65536)) !== false) {
                $line = trim($line);
                if ($line === '') continue;
                if ($closed) return null;
                if ($type === null) {
                    if ($line === '<?xml version="1.0" encoding="UTF-8"?>') continue;
                    if (!preg_match('~^<(urlset|sitemapindex) xmlns="http://www\.sitemaps\.org/schemas/sitemap/0\.9">$~D', $line, $match)) return null;
                    $type = $match[1];
                    continue;
                }
                if ($line === '</' . $type . '>') {
                    $closed = true;
                    continue;
                }
                if ($type === 'urlset') {
                    if (!str_starts_with($line, '<url><loc>') || !str_ends_with($line, '</url>')) return null;
                    $urls++;
                    continue;
                }
                if (!preg_match('~^<sitemap><loc>https?://[^<>]+/(sitemap-[a-f0-9]{64}\.xml)</loc></sitemap>$~D', $line, $match)) return null;
                if (isset($chunks[$match[1]])) return null;
                $chunks[$match[1]] = $match[1];
            }
            if (!$closed || !feof($handle)) return null;
            return ['type' => $type, 'urls' => $urls, 'chunks' => $chunks, 'modified' => $stat['mtime'] ?? null];
        } finally {
            fclose($handle);
        }
    }
}
