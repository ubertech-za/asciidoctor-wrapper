<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper;

use InvalidArgumentException;
use UbertechZa\AsciidoctorWrapper\Style\FontStyle;

class FontManager
{
    private array $registeredFonts = [];
    private ?string $fontsPath = null;

    public function registerFont(string $name, FontStyle $font): void
    {
        $this->validateFontPaths($font);
        $this->registeredFonts[$name] = $font;
    }

    public function getFont(string $name): ?FontStyle
    {
        return $this->registeredFonts[$name] ?? null;
    }

    public function getAllFonts(): array
    {
        return $this->registeredFonts;
    }

    public function setFontsPath(string $path): void
    {
        if (!is_dir($path)) {
            throw new InvalidArgumentException('Fonts path does not exist: ' . $path);
        }
        
        $this->fontsPath = $path;
    }

    public function getFontsPath(): ?string
    {
        return $this->fontsPath;
    }

    public function validateFontPaths(FontStyle $font): bool
    {
        $paths = array_filter([
            $font->regularPath,
            $font->boldPath,
            $font->italicPath
        ]);

        foreach ($paths as $path) {
            if (!file_exists($path)) {
                throw new InvalidArgumentException('Font file not found: ' . $path);
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($extension, ['ttf', 'otf', 'woff', 'woff2'])) {
                throw new InvalidArgumentException('Unsupported font format: ' . $extension);
            }
        }

        return true;
    }

    public function generateFontFaceCSS(FontStyle $font): string
    {
        $css = '';

        if ($font->regularPath !== null) {
            $css .= $this->generateSingleFontFace($font->family, $font->regularPath, 'normal', 'normal');
        }

        if ($font->boldPath !== null) {
            $css .= $this->generateSingleFontFace($font->family, $font->boldPath, 'bold', 'normal');
        }

        if ($font->italicPath !== null) {
            $css .= $this->generateSingleFontFace($font->family, $font->italicPath, 'normal', 'italic');
        }

        return $css;
    }

    private function generateSingleFontFace(string $family, string $path, string $weight, string $style): string
    {
        $format = $this->getFontFormat($path);
        
        return "@font-face {\n" .
               "  font-family: '{$family}';\n" .
               "  src: url('{$path}') format('{$format}');\n" .
               "  font-weight: {$weight};\n" .
               "  font-style: {$style};\n" .
               "}\n\n";
    }

    private function getFontFormat(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        
        return match ($extension) {
            'ttf' => 'truetype',
            'otf' => 'opentype',
            'woff' => 'woff',
            'woff2' => 'woff2',
            default => 'truetype'
        };
    }
}