<?php

declare(strict_types=1);

namespace Gingerminds\LaravelMultisite\Services\Translation;

use Illuminate\Http\UploadedFile;

/**
 * Decides whether a submitted translation (one language's fields) carries any
 * content. Technical keys (`id`, `site_id`, `*_id` file references, `*_remove` flags)
 * don't count: a language with only those is empty and is not persisted.
 */
final class TranslationPayload
{
    /**
     * @param array<array-key, mixed> $fields
     */
    public static function isBlank(array $fields): bool
    {
        foreach ($fields as $key => $value) {
            if (self::isTechnicalKey((string) $key)) {
                continue;
            }

            if (!self::isBlankValue($value)) {
                return false;
            }
        }

        return true;
    }

    private static function isTechnicalKey(string $key): bool
    {
        return $key === 'id' || str_ends_with($key, '_id') || str_ends_with($key, '_remove');
    }

    private static function isBlankValue(mixed $value): bool
    {
        return match (true) {
            $value instanceof UploadedFile => false,
            is_array($value)               => self::isBlank($value),
            is_string($value)              => self::isBlankString($value),
            default                        => $value === null || $value === false,
        };
    }

    private static function isBlankString(string $value): bool
    {
        // Emptied WYSIWYG fields submit markup such as `<p></p>`.
        $text = trim(html_entity_decode(strip_tags($value, '<img><iframe><video>')), " \t\n\r\0\x0B\u{A0}");

        return in_array($text, ['', '[]', '{}', 'null'], true);
    }
}
