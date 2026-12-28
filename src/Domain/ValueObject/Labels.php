<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

use SubsMan\Domain\Exception\InvalidValue;

/** Descriptive data without influence on dates or amounts. */
final readonly class Labels
{
    public const string DEFAULT_COLOR = '#445577';
    public const int MAX_LENGTH = 80;

    public function __construct(
        public string $category = '',
        public string $profile = '',
        public string $paymentMethod = '',
        public string $color = self::DEFAULT_COLOR,
        public string $notes = '',
        public string $link = '',
    ) {
        foreach (['category' => $category, 'profile' => $profile, 'paymentMethod' => $paymentMethod] as $field => $value) {
            if (mb_strlen($value) > self::MAX_LENGTH) { throw new InvalidValue($field, 'Text zu lang.'); }
        }
        if (mb_strlen($notes) > 4000) { throw new InvalidValue('notes', 'Text zu lang.'); }
        if (!self::isColor($color)) { throw new InvalidValue('color'); }
        // Only web links: a javascript: URL would run in the browser when clicked.
        if ($link !== '' && (strlen($link) > 2000 || !preg_match('~\Ahttps?://~i', $link) || !filter_var($link, FILTER_VALIDATE_URL))) {
            throw new InvalidValue('link');
        }
    }

    public static function isColor(string $value): bool { return preg_match('/\A#[0-9a-f]{6}\z/', $value) === 1; }
}
