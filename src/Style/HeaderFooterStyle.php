<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Style;

class HeaderFooterStyle
{
    public function __construct(
        public ?string $height = null,
        public ?float $lineHeight = null,
        public ?string $verticalAlign = null,
        public ?array $recto = null,
        public ?array $verso = null
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'height' => $this->height,
            'line_height' => $this->lineHeight,
            'vertical_align' => $this->verticalAlign,
            'recto' => $this->recto,
            'verso' => $this->verso,
        ]);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            height: $data['height'] ?? null,
            lineHeight: $data['line_height'] ?? null,
            verticalAlign: $data['vertical_align'] ?? null,
            recto: $data['recto'] ?? null,
            verso: $data['verso'] ?? null
        );
    }
}