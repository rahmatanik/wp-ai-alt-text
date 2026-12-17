<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../includes/class-alt-text-sanitizer.php';
require __DIR__ . '/../includes/class-vision-request.php';

use WPAIALT\Alt_Text_Sanitizer as S;
use WPAIALT\Vision_Request as V;

test('strips boilerplate prefixes and quotes', function () {
    eq('Red bicycle leaning on a brick wall', S::clean('"An image of a photo of red bicycle leaning on a brick wall."'));
    eq('Golden retriever running on a beach', S::clean("This image shows: golden retriever running on a beach"));
});

test('truncates at a word boundary', function () {
    $long = str_repeat('word ', 40);
    $out = S::clean($long, 50);
    eq(true, mb_strlen($out) <= 50);
    eq(false, str_ends_with($out, ' '));
});

test('handles unicode', function () {
    eq('ঢাকার রাস্তায় রিকশা', S::clean('  ঢাকার   রাস্তায় রিকশা  '));
});

test('builds an OpenAI-compatible payload', function () {
    $p = V::payload('gpt-4o-mini', V::data_url('abc', 'image/png'), 'English', 'Leather Wallet');
    eq('image_url', $p['messages'][0]['content'][1]['type']);
    eq('data:image/png;base64,YWJj', $p['messages'][0]['content'][1]['image_url']['url']);
    eq(true, str_contains($p['messages'][0]['content'][0]['text'], 'Leather Wallet'));
});

test('parses responses and endpoints', function () {
    eq('A cat', V::parse_response('{"choices":[{"message":{"content":"A cat"}}]}'));
    eq('A dog', V::parse_response('{"choices":[{"message":{"content":[{"type":"text","text":"A dog"}]}}]}'));
    eq(null, V::parse_response('{"error":{"message":"bad key"}}'));
    eq('https://api.groq.com/openai/v1/chat/completions', V::endpoint('https://api.groq.com/openai/v1/'));
});

done();
