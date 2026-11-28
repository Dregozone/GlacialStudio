<?php

use App\Support\ContactInputSanitizer;

it('strips script and style blocks with their contents', function () {
    $sanitizer = new ContactInputSanitizer;

    expect($sanitizer->clean('Hello<script>alert(1)</script> there<style>body{}</style>'))
        ->toBe('Hello there')
        ->and($sanitizer->clean('<scr<script>x</script>ipt>alert(1)</script>Hi'))
        ->toBe('Hi');
});

it('strips remaining tags and trims the value', function () {
    expect((new ContactInputSanitizer)->clean("  <b>Bold</b> <a href=\"#\">link</a>\n"))
        ->toBe('Bold link');
});

it('returns an empty string for non-string values', function (mixed $value) {
    expect((new ContactInputSanitizer)->clean($value))->toBe('');
})->with([
    'null' => null,
    'array' => [['a']],
    'integer' => 42,
]);

it('squishes the name, lowercases the email and keeps the message line breaks', function () {
    expect((new ContactInputSanitizer)->sanitize(
        "  Jane \n  <i>Doe</i> ",
        ' Jane.Doe@Example.COM ',
        "Line one\n\nLine <b>two</b>",
    ))->toBe([
        'name' => 'Jane Doe',
        'email' => 'jane.doe@example.com',
        'message' => "Line one\n\nLine two",
    ]);
});

it('caps the message length in the shared rules', function () {
    expect(ContactInputSanitizer::rules()['message'])
        ->toContain('max:'.ContactInputSanitizer::MAX_MESSAGE_LENGTH);
});
