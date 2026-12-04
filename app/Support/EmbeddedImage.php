<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Saves a picture from an uploaded page on the public disk: one written into
 * the page (a data: address) or one the page links to on the web. Only real
 * JPEG, PNG, GIF and WebP pictures are kept (the bytes are checked, not the
 * name), up to 15 MB; the file is named by its content, so uploading the page
 * again reuses it.
 */
final class EmbeddedImage
{
    public const MAX_BYTES = 15 * 1024 * 1024;

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

    /** The path on the public disk (e.g. atlas/3f2a….jpg) of the picture in a data: address, or null. */
    public static function fromDataUri(string $uri, string $directory): ?string
    {
        if (preg_match('#^data:image/[a-z0-9.+-]+((?:;[^,;]*)*),#i', substr($uri, 0, 300), $match) !== 1) {
            return null;
        }
        $payload = substr($uri, strlen($match[0]));
        $bytes = str_contains(strtolower($match[1]), 'base64')
            ? base64_decode(preg_replace('/\s+/', '', $payload) ?? '', true)
            : rawurldecode($payload);

        return is_string($bytes) ? self::save($bytes, $directory) : null;
    }

    /** The path on the public disk of a picture downloaded from a web address, or null. */
    public static function fromUrl(string $url, string $directory): ?string
    {
        if (preg_match('#^https?://#i', $url) !== 1) {
            return null;
        }
        try {
            $response = Http::timeout(30)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; ImageAtlasImport/1.0)'])->get($url);
        } catch (Throwable) {
            return null;
        }

        return $response->successful() ? self::save($response->body(), $directory) : null;
    }

    /** Keeps the bytes when they are a picture of an accepted type. */
    public static function save(string $bytes, string $directory): ?string
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        $extension = is_array($info) ? (self::TYPES[strtolower($info['mime'])] ?? null) : null;
        if ($extension === null) {
            return null;
        }
        $path = trim($directory, '/').'/'.sha1($bytes).'.'.$extension;
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            $disk->put($path, $bytes);
        }

        return $path;
    }
}
