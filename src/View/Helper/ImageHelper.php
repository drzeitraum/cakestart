<?php
declare(strict_types=1);

namespace CakeStart\View\Helper;

use Cake\Cache\Cache;
use Cake\View\Helper;

class ImageHelper extends Helper
{
    protected array $helpers = ['Html'];

    /** Renders an image with automatic dimension detection and caching. */
    public function render(string $path, array $options = []): string
    {
        // Skip dimension detection if dimensions are provided.
        if (!isset($options['width']) && !isset($options['height']) && !preg_match('~^(https?:)?//|^data:~i', $path)) {
            $relative = str_starts_with($path, '/') ? ltrim($path, '/') : 'img/' . $path;
            $root = realpath(WWW_ROOT);
            $file = realpath(WWW_ROOT . str_replace('/', DS, $relative));

            if ($root && $file && str_starts_with($file, $root . DS) && is_file($file)) {
                $mtime = filemtime($file);

                if ($mtime !== false) {
                    $key = 'cakestart_image_' . md5($file . ':' . $mtime);
                    $size = Cache::remember($key, static function () use ($file) {
                        $info = @getimagesize($file);
                        return $info ? [(int)$info[0], (int)$info[1]] : null;
                    });

                    if ($size) $options += ['width' => $size[0], 'height' => $size[1]];
                }
            }
        }

        return $this->Html->image($path, $options);
    }
}
