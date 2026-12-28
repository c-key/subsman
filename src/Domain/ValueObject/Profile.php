<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

use SubsMan\Domain\Exception\InvalidValue;

/** Appearance of a profile. The image is a small data URL, empty for none. */
final readonly class Profile
{
    private const int MAX_IMAGE_BYTES = 24_000;
    private const int MAX_IMAGE_PIXELS = 256;

    public function __construct(public string $name, public string $color, public string $image = '')
    {
        if ($name === '' || mb_strlen($name) > Labels::MAX_LENGTH) { throw new InvalidValue('profile'); }
        if (!Labels::isColor($color)) { throw new InvalidValue('color'); }
        if ($image !== '' && !self::isImage($image)) { throw new InvalidValue('image'); }
    }

    /** Accepts bitmaps only and checks the content, not just the declared type. */
    private static function isImage(string $url): bool
    {
        if (strlen($url) > self::MAX_IMAGE_BYTES || !preg_match('~\Adata:(image/(?:png|jpeg|webp));base64,([A-Za-z0-9+/]+={0,2})\z~', $url, $parts)) { return false; }
        // Broken data raises a notice, the return value is enough here.
        $size = @getimagesizefromstring((string)base64_decode($parts[2], true));
        return $size !== false && $size['mime'] === $parts[1] && max($size[0], $size[1]) <= self::MAX_IMAGE_PIXELS;
    }
}
