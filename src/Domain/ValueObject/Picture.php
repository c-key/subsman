<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

/** Small bitmap as a data URL, for profiles and logos. */
final class Picture
{
    private const int MAX_BYTES = 24_000;
    private const int MAX_PIXELS = 256;

    /** Accepts bitmaps only and checks the content, not just the declared type. */
    public static function isValid(string $url): bool
    {
        if (strlen($url) > self::MAX_BYTES || !preg_match('~\Adata:(image/(?:png|jpeg|webp));base64,([A-Za-z0-9+/]+={0,2})\z~', $url, $parts)) { return false; }
        // Broken data raises a notice, the return value is enough here.
        $size = @getimagesizefromstring((string)base64_decode($parts[2], true));
        return $size !== false && $size['mime'] === $parts[1] && max($size[0], $size[1]) <= self::MAX_PIXELS;
    }
}
