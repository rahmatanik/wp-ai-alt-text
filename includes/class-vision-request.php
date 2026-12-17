<?php
namespace WPAIALT;

/**
 * Builds the chat-completions payload for OpenAI-compatible vision APIs (pure PHP).
 */
final class Vision_Request
{
    public static function prompt(string $language, string $context = ''): string
    {
        $p = "Write alt text for this image in {$language}. Describe what matters for someone who cannot see it, "
           . "in one sentence of at most 125 characters. Do not start with 'Image of' or 'Photo of'. "
           . "Mention visible text if it is important. Return only the alt text.";
        if ($context !== '') {
            $p .= "\nContext (page or product title): " . mb_substr($context, 0, 200);
        }
        return $p;
    }

    /** @return array<string,mixed> */
    public static function payload(string $model, string $imageDataUrl, string $language, string $context = ''): array
    {
        return [
            'model' => $model,
            'max_tokens' => 120,
            'temperature' => 0.2,
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => self::prompt($language, $context)],
                    ['type' => 'image_url', 'image_url' => ['url' => $imageDataUrl, 'detail' => 'low']],
                ],
            ]],
        ];
    }

    public static function data_url(string $bytes, string $mime): string
    {
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /** Extract the message text from a chat-completions response body. */
    public static function parse_response(string $body): ?string
    {
        $json = json_decode($body, true);
        $content = $json['choices'][0]['message']['content'] ?? null;
        if (is_array($content)) { // some providers return content parts
            $content = implode(' ', array_map(static fn ($p) => $p['text'] ?? '', $content));
        }
        return is_string($content) && trim($content) !== '' ? $content : null;
    }

    public static function endpoint(string $baseUrl): string
    {
        $base = rtrim($baseUrl, '/');
        return str_ends_with($base, '/chat/completions') ? $base : $base . '/chat/completions';
    }
}
