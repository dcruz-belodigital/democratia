<?php

declare(strict_types=1);

use App\Support\OklchColour;

it('converts the brand accent to sRGB', function () {
    // Verified against the OKLab reference pipeline; ImageMagick's own oklch()
    // parsing disagrees, which is why this conversion exists.
    expect(OklchColour::fromCss('oklch(48% 0.17 262)')->toHex())->toBe('#2256BB')
        ->and(OklchColour::fromCss('oklch(72% 0.14 262)')->toHex())->toBe('#73A3FC');
});

it('converts the achromatic ends exactly', function () {
    expect(OklchColour::fromCss('oklch(100% 0 0)')->toHex())->toBe('#FFFFFF')
        ->and(OklchColour::fromCss('oklch(0% 0 0)')->toHex())->toBe('#000000');
});

it('parses the components out of the CSS form', function () {
    $colour = OklchColour::fromCss('oklch(48% 0.17 262)');

    expect($colour->lightness)->toBe(0.48)
        ->and($colour->chroma)->toBe(0.17)
        ->and($colour->hue)->toBe(262.0);
});

it('tolerates the surrounding declaration', function () {
    expect(OklchColour::fromCss('--accent:   oklch( 48%  0.17  262 );')->toHex())->toBe('#2256BB');
});

it('rejects anything that is not an oklch colour', function (string $value) {
    expect(fn () => OklchColour::fromCss($value))->toThrow(InvalidArgumentException::class);
})->with([
    ['#2256BB'],
    ['rgb(34, 86, 187)'],
    ['oklch(48% 0.17)'],
    [''],
]);

it('clamps a colour outside the sRGB gamut instead of overflowing', function () {
    // Maximum chroma at mid lightness is well outside sRGB; every channel must
    // still land inside 0-255.
    foreach (OklchColour::fromCss('oklch(50% 0.4 150)')->toRgb() as $channel) {
        expect($channel)->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(255);
    }
});

it('round-trips greys down the lightness scale', function () {
    foreach ([0, 25, 50, 75, 100] as $lightness) {
        [$red, $green, $blue] = OklchColour::fromCss("oklch({$lightness}% 0 0)")->toRgb();

        expect($red)->toBe($green)->and($green)->toBe($blue);
    }
});
