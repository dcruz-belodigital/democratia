<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\OklchColour;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Imagick;
use ImagickDraw;
use ImagickPixel;
use RuntimeException;

/**
 * Regenerates the favicon set from the accent colour in resources/css/app.css.
 *
 * The mark is the same dot that sits before the wordmark in the header, so the
 * stylesheet stays the single source of truth: change `--accent` there, run this,
 * and the tab icon follows. A test asserts the committed SVG still matches the
 * stylesheet, which turns drift into a failing build rather than a stale icon.
 *
 * Three files are produced, because one format does not cover every browser:
 *
 *  - favicon.svg          preferred everywhere it is supported, and the only one
 *                         that can carry both palettes
 *  - favicon.ico          the fallback browsers fetch unprompted; 16 and 32
 *  - apple-touch-icon.png 180px on an opaque surface, because iOS composites a
 *                         transparent icon onto black
 */
class GenerateBrandIcons extends Command
{
    protected $signature = 'brand:icons';

    protected $description = 'Regenerate the favicon set from the accent colour in the stylesheet';

    /**
     * The dot occupies most of the canvas: at 16 pixels a faithfully small dot
     * would be a speck, so the mark is scaled up rather than reproduced literally.
     */
    private const RADIUS_RATIO = 0.44;

    /**
     * Drawing larger and scaling down gives clean edges at 16 pixels, which
     * ImagickDraw's own anti-aliasing does not manage on its own.
     */
    private const SUPERSAMPLE = 8;

    public function handle(): int
    {
        $stylesheet = File::get(resource_path('css/app.css'));

        $light = $this->accent($stylesheet, ':root {');
        $dark = $this->accent($stylesheet, ":root[data-theme='dark'] {");
        $surface = $this->token($stylesheet, ':root {', 'surface-raised');

        $this->writeSvg($light, $dark);
        $this->writeIco($light);
        $this->writeAppleTouchIcon($light, $surface);

        $this->components->info(sprintf(
            'Brand icons regenerated from %s (light) and %s (dark).',
            $light->toHex(),
            $dark->toHex(),
        ));

        return self::SUCCESS;
    }

    /**
     * The SVG carries the OKLCH values verbatim, so it is pixel-identical to the
     * header dot, and switches palette with the browser chrome.
     *
     * Each rule states the sRGB equivalent first and the OKLCH value second.
     * Anything that cannot parse `oklch()` drops that declaration and keeps the
     * hex, which is the same colour converted; anything that can uses the source
     * value. The `fill` attribute is a last resort for renderers that ignore
     * `<style>` altogether — ImageMagick, for one.
     */
    private function writeSvg(OklchColour $light, OklchColour $dark): void
    {
        $radius = round(self::RADIUS_RATIO * 32, 2);

        // The closing marker's indentation is stripped by PHP itself, so what is
        // written is already flush left.
        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" role="img" aria-label="Democratia">
                <style>
                    circle {
                        fill: {$light->toHex()};
                        fill: oklch({$this->css($light)});
                    }

                    @media (prefers-color-scheme: dark) {
                        circle {
                            fill: {$dark->toHex()};
                            fill: oklch({$this->css($dark)});
                        }
                    }
                </style>

                <circle cx="16" cy="16" r="{$radius}" fill="{$light->toHex()}" />
            </svg>
            SVG;

        File::put(public_path('favicon.svg'), $svg."\n");
    }

    /**
     * 16 and 32 only. ImageMagick stores ICO frames as uncompressed bitmaps, so a
     * 48 pixel frame alone would add 9 KB for a size nothing but a Windows desktop
     * shortcut asks for. Every browser fallback wants 16 or 32, and anything
     * modern takes the SVG instead.
     */
    private function writeIco(OklchColour $accent): void
    {
        $ico = new Imagick;

        foreach ([16, 32] as $size) {
            $ico->addImage($this->dot($size, $accent, null));
        }

        $ico->setImageFormat('ico');
        $ico->writeImages(public_path('favicon.ico'), true);
        $ico->clear();
    }

    private function writeAppleTouchIcon(OklchColour $accent, OklchColour $surface): void
    {
        $icon = $this->dot(180, $accent, $surface);

        $icon->setImageFormat('png32');
        $icon->writeImage(public_path('apple-touch-icon.png'));
        $icon->clear();
    }

    /**
     * One square canvas holding a centred, filled circle.
     */
    private function dot(int $size, OklchColour $accent, ?OklchColour $background): Imagick
    {
        $canvas = $size * self::SUPERSAMPLE;
        $centre = $canvas / 2;

        $image = new Imagick;
        $image->newImage(
            $canvas,
            $canvas,
            new ImagickPixel($background === null ? 'transparent' : $background->toHex()),
            'png',
        );

        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel($accent->toHex()));
        $draw->circle($centre, $centre, $centre, $centre - self::RADIUS_RATIO * $canvas);

        $image->drawImage($draw);
        $image->resizeImage($size, $size, Imagick::FILTER_LANCZOS, 1);

        // ImageMagick is often built at 16 bits per channel, which an icon has no
        // use for. Eight bits and no metadata keeps the files small.
        $image->setImageDepth(8);
        $image->stripImage();
        $image->setImageFormat('png32');

        return $image;
    }

    private function accent(string $stylesheet, string $selector): OklchColour
    {
        return $this->token($stylesheet, $selector, 'accent');
    }

    /**
     * Reads one custom property out of the block introduced by the given selector.
     */
    private function token(string $stylesheet, string $selector, string $property): OklchColour
    {
        $start = strpos($stylesheet, $selector);

        if ($start === false) {
            throw new RuntimeException(sprintf('Could not find "%s" in the stylesheet.', $selector));
        }

        $end = strpos($stylesheet, '}', $start);
        $block = substr($stylesheet, $start, $end === false ? null : $end - $start);

        if (preg_match('/--'.preg_quote($property, '/').':\s*(oklch\([^)]*\))/', $block, $matches) !== 1) {
            throw new RuntimeException(sprintf('Could not find --%s under "%s".', $property, $selector));
        }

        return OklchColour::fromCss($matches[1]);
    }

    private function css(OklchColour $colour): string
    {
        return sprintf(
            '%s%% %s %s',
            rtrim(rtrim(number_format($colour->lightness * 100, 2, '.', ''), '0'), '.'),
            rtrim(rtrim(number_format($colour->chroma, 4, '.', ''), '0'), '.'),
            rtrim(rtrim(number_format($colour->hue, 2, '.', ''), '0'), '.'),
        );
    }
}
