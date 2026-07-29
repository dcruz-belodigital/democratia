<?php

declare(strict_types=1);

use App\Support\OklchColour;
use Illuminate\Support\Facades\File;

/**
 * Reads one custom property out of a selector's block in the stylesheet, the same
 * way the generator does, so these tests fail if the two ever disagree.
 */
function stylesheetToken(string $selector, string $property = 'accent'): OklchColour
{
    $css = File::get(resource_path('css/app.css'));
    $start = strpos($css, $selector);
    $block = substr($css, (int) $start, (int) strpos($css, '}', (int) $start) - (int) $start);

    preg_match('/--'.$property.':\s*(oklch\([^)]*\))/', $block, $matches);

    return OklchColour::fromCss($matches[1]);
}

it('ships the three icon files the layouts reference', function (string $file) {
    expect(File::exists(public_path($file)))->toBeTrue("public/{$file} is missing");
})->with([['favicon.svg'], ['favicon.ico'], ['apple-touch-icon.png']]);

it('draws the favicon in the accent colour from the stylesheet', function () {
    $svg = File::get(public_path('favicon.svg'));

    $light = stylesheetToken(':root {');
    $dark = stylesheetToken(":root[data-theme='dark'] {");

    // The OKLCH source values, so the mark is identical to the header dot...
    expect($svg)->toContain('oklch(48% 0.17 262)')
        ->toContain('oklch(72% 0.14 262)')
        // ...and their sRGB equivalents, for anything that cannot parse oklch().
        ->toContain($light->toHex())
        ->toContain($dark->toHex());
});

it('switches the favicon palette with the browser chrome', function () {
    expect(File::get(public_path('favicon.svg')))
        ->toContain('@media (prefers-color-scheme: dark)');
});

it('draws a circle, like the mark beside the wordmark', function () {
    $svg = File::get(public_path('favicon.svg'));
    $header = File::get(resource_path('views/components/brand.blade.php'));

    expect($svg)->toContain('<circle')
        ->toContain('viewBox="0 0 32 32"')
        // The header mark is a rounded-full span filled with the accent token.
        ->and($header)->toContain('rounded-full')
        ->toContain('bg-accent');
});

it('rasterises the favicon to the accent colour on a transparent field', function () {
    $svg = new Imagick;
    $svg->setBackgroundColor(new ImagickPixel('transparent'));
    $svg->readImageBlob(File::get(public_path('favicon.svg')));

    $centre = $svg->getImagePixelColor(16, 16);
    $corner = $svg->getImagePixelColor(0, 0);

    $hex = sprintf(
        '#%02X%02X%02X',
        (int) round($centre->getColorValue(Imagick::COLOR_RED) * 255),
        (int) round($centre->getColorValue(Imagick::COLOR_GREEN) * 255),
        (int) round($centre->getColorValue(Imagick::COLOR_BLUE) * 255),
    );

    expect($hex)->toBe(stylesheetToken(':root {')->toHex())
        ->and($centre->getColorValue(Imagick::COLOR_ALPHA))->toBe(1.0)
        ->and($corner->getColorValue(Imagick::COLOR_ALPHA))->toBe(0.0);
})->skip(fn () => ! extension_loaded('imagick'), 'Imagick is not installed.');

it('offers the .ico at the two sizes browsers fall back to', function () {
    $ico = new Imagick(public_path('favicon.ico'));

    $sizes = [];

    foreach ($ico as $frame) {
        $sizes[] = $frame->getImageWidth();

        expect($frame->getImagePixelColor(
            (int) ($frame->getImageWidth() / 2),
            (int) ($frame->getImageHeight() / 2),
        )->getColorValue(Imagick::COLOR_ALPHA))->toBe(1.0);
    }

    expect($sizes)->toBe([16, 32]);
})->skip(fn () => ! extension_loaded('imagick'), 'Imagick is not installed.');

it('gives the Apple touch icon an opaque background, because iOS has no transparency', function () {
    $icon = new Imagick(public_path('apple-touch-icon.png'));

    expect($icon->getImageWidth())->toBe(180)
        ->and($icon->getImageHeight())->toBe(180)
        ->and($icon->getImagePixelColor(0, 0)->getColorValue(Imagick::COLOR_ALPHA))->toBe(1.0)
        ->and($icon->getImagePixelColor(90, 90)->getColorValue(Imagick::COLOR_ALPHA))->toBe(1.0);
})->skip(fn () => ! extension_loaded('imagick'), 'Imagick is not installed.');

it('references every icon from both layouts', function () {
    foreach (['home', 'login'] as $route) {
        $this->get(route($route))
            ->assertSuccessful()
            ->assertSee('favicon.svg', escape: false)
            ->assertSee('favicon.ico', escape: false)
            ->assertSee('apple-touch-icon.png', escape: false)
            ->assertSee('type="image/svg+xml"', escape: false);
    }
});

it('regenerates the icons deterministically', function () {
    $before = collect(['favicon.svg', 'favicon.ico', 'apple-touch-icon.png'])
        ->mapWithKeys(fn (string $file): array => [$file => md5_file(public_path($file))]);

    $this->artisan('brand:icons')->assertSuccessful();

    $before->each(fn (string $hash, string $file) => expect(md5_file(public_path($file)))
        ->toBe($hash, "public/{$file} changed when regenerated, so the committed file was stale"));
})->skip(fn () => ! extension_loaded('imagick'), 'Imagick is not installed.');
