<?php
namespace WPAIALT;

/**
 * Cleans model output into good alt text (pure PHP, no WordPress dependency).
 */
final class Alt_Text_Sanitizer
{
    private const BANNED_PREFIXES = [
        'an image of', 'a image of', 'image of', 'a picture of', 'picture of', 'a photo of', 'photo of',
        'a photograph of', 'photograph of', 'this image shows', 'the image shows', 'this is an image of', 'alt text:',
    ];

    public static function clean(string $raw, int $maxLength = 125): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($raw)) ?? '');
        $text = preg_replace('/^[\s"\'`“”‘’]+|[\s"\'`“”‘’]+$/u', '', $text) ?? $text;

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach (self::BANNED_PREFIXES as $prefix) {
                if (stripos($text, $prefix) === 0) {
                    $text = ltrim(substr($text, strlen($prefix)), " ,:-");
                    $changed = true;
                }
            }
        }

        if ($text === '') {
            return '';
        }
        $text = mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);

        if (mb_strlen($text) > $maxLength) {
            $cut = mb_substr($text, 0, $maxLength);
            $space = mb_strrpos($cut, ' ');
            $text = rtrim($space !== false && $space > $maxLength * 0.6 ? mb_substr($cut, 0, $space) : $cut, " ,;:-");
        }
        return rtrim($text, '.');
    }
}
