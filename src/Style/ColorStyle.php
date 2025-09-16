<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Style;

use InvalidArgumentException;

class ColorStyle
{
    private const NAMED_COLORS = [
        'red', 'blue', 'green', 'yellow', 'orange', 'purple', 'pink', 'brown',
        'black', 'white', 'gray', 'grey', 'cyan', 'magenta', 'lime', 'maroon',
        'navy', 'olive', 'silver', 'teal', 'aqua', 'fuchsia'
    ];

    public function __construct(
        public string $primary,
        public string $secondary,
        public string $accent,
        public string $text,
        public string $background
    ) {
        $this->validateColor($primary, 'primary');
        $this->validateColor($secondary, 'secondary');
        $this->validateColor($accent, 'accent');
        $this->validateColor($text, 'text');
        $this->validateColor($background, 'background');
    }

    public function toArray(): array
    {
        return [
            'primary' => $this->primary,
            'secondary' => $this->secondary,
            'accent' => $this->accent,
            'text' => $this->text,
            'background' => $this->background,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            primary: $data['primary'],
            secondary: $data['secondary'],
            accent: $data['accent'],
            text: $data['text'],
            background: $data['background']
        );
    }

    private function validateColor(string $color, string $field): void
    {
        if ($this->isValidColor($color)) {
            return;
        }

        throw new InvalidArgumentException("Invalid color format for {$field}: {$color}");
    }

    private function isValidColor(string $color): bool
    {
        // Check hex colors (#rgb, #rrggbb)
        if (preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $color)) {
            return true;
        }

        // Check RGB format
        if (preg_match('/^rgb\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*\)$/', $color)) {
            return true;
        }

        // Check RGBA format
        if (preg_match('/^rgba\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*,\s*[\d.]+\s*\)$/', $color)) {
            return true;
        }

        // Check named colors
        if (in_array(strtolower($color), self::NAMED_COLORS)) {
            return true;
        }

        return false;
    }
}