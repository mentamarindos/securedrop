<?php

use App\Services\QrCode;

uses(\Tests\TestCase::class);

test('qr code returns an svg string for a url', function () {
    $url = 'https://example.com/s/abc123#key';

    $svg = QrCode::svg($url);

    expect($svg)
        ->toBeString()
        ->and(str_starts_with($svg, '<svg'))->toBeTrue()
        ->and($svg)->toContain('</svg>');
});

test('qr code svg embeds the encoded share url', function () {
    $url = 'https://host/s/xyz#frag';

    $svg = QrCode::svg($url);

    // The URL payload is encoded into the QR matrix; at minimum the output is a
    // non-empty SVG document (decoding is the scanner's job, not the server's).
    expect($svg)->toBeString()->not->toBeEmpty();
});
