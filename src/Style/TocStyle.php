<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Style;

class TocStyle
{
    public function __construct(
        public ?int $indent = null,
        public ?int $fontSize = null,
        public ?float $lineHeight = null,
        public ?int $marginTop = null,
        public ?int $marginBottom = null
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'indent' => $this->indent,
            'font_size' => $this->fontSize,
            'line_height' => $this->lineHeight,
            'margin_top' => $this->marginTop,
            'margin_bottom' => $this->marginBottom,
        ]);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            indent: $data['indent'] ?? null,
            fontSize: $data['font_size'] ?? null,
            lineHeight: $data['line_height'] ?? null,
            marginTop: $data['margin_top'] ?? null,
            marginBottom: $data['margin_bottom'] ?? null
        );
    }
}