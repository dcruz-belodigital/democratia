<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * An OKLCH colour, and its conversion to sRGB.
 *
 * The interface defines every colour in OKLCH, which browsers render natively, so
 * nothing normally needs converting. Raster brand assets do: an `.ico` and a PNG
 * hold plain sRGB bytes. ImageMagick accepts an `oklch()` string but interprets
 * it incorrectly — it reads the hue as if it were degrees on a different scale —
 * so the conversion is done here instead of delegating it.
 *
 * The maths is the standard OKLab pipeline: OKLCH → OKLab → linear sRGB → gamma
 * encoded sRGB, with the matrices from Björn Ottosson's definition.
 */
final readonly class OklchColour
{
    public function __construct(
        public float $lightness,
        public float $chroma,
        public float $hue,
    ) {}

    /**
     * Parses the CSS form, e.g. `oklch(48% 0.17 262)`.
     */
    public static function fromCss(string $value): self
    {
        $pattern = '/oklch\(\s*([\d.]+)%\s+([\d.]+)\s+([\d.]+)\s*\)/i';

        if (preg_match($pattern, $value, $matches) !== 1) {
            throw new InvalidArgumentException(sprintf('Not an oklch() colour: %s', $value));
        }

        return new self((float) $matches[1] / 100, (float) $matches[2], (float) $matches[3]);
    }

    public function toHex(): string
    {
        [$red, $green, $blue] = $this->toRgb();

        return sprintf('#%02X%02X%02X', $red, $green, $blue);
    }

    /**
     * @return array{0: int, 1: int, 2: int} each channel 0-255
     */
    public function toRgb(): array
    {
        $hue = deg2rad($this->hue);
        $a = $this->chroma * cos($hue);
        $b = $this->chroma * sin($hue);

        // OKLab to the intermediate cone responses, then cubed.
        $long = ($this->lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $medium = ($this->lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $short = ($this->lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return [
            $this->encode(4.0767416621 * $long - 3.3077115913 * $medium + 0.2309699292 * $short),
            $this->encode(-1.2684380046 * $long + 2.6097574011 * $medium - 0.3413193965 * $short),
            $this->encode(-0.0041960863 * $long - 0.7034186147 * $medium + 1.7076147010 * $short),
        ];
    }

    /**
     * Gamma encodes one linear channel and clamps it into the sRGB gamut.
     */
    private function encode(float $channel): int
    {
        $encoded = $channel <= 0.0031308
            ? 12.92 * $channel
            : 1.055 * $channel ** (1 / 2.4) - 0.055;

        return (int) round(max(0.0, min(1.0, $encoded)) * 255);
    }
}
