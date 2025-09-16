<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Style;

class ElementStyle
{
    public function __construct(
        public ?FontStyle $font = null,
        public ?string $color = null,
        public ?string $backgroundColor = null,
        public ?string $border = null,
        public ?string $padding = null,
        public ?string $margin = null,
        public ?string $textTransform = null,
        public array $customProperties = []
    ) {}

    public function toArray(): array
    {
        return [
            'font' => $this->font?->toArray(),
            'color' => $this->color,
            'backgroundColor' => $this->backgroundColor,
            'border' => $this->border,
            'padding' => $this->padding,
            'margin' => $this->margin,
            'text_transform' => $this->textTransform,
            'customProperties' => $this->customProperties,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            font: isset($data['font']) ? FontStyle::fromArray($data['font']) : null,
            color: $data['color'] ?? null,
            backgroundColor: $data['backgroundColor'] ?? null,
            border: $data['border'] ?? null,
            padding: $data['padding'] ?? null,
            margin: $data['margin'] ?? null,
            textTransform: $data['text_transform'] ?? null,
            customProperties: $data['customProperties'] ?? []
        );
    }

    public function merge(ElementStyle $override): self
    {
        return new self(
            font: $override->font ?? $this->font,
            color: $override->color ?? $this->color,
            backgroundColor: $override->backgroundColor ?? $this->backgroundColor,
            border: $override->border ?? $this->border,
            padding: $override->padding ?? $this->padding,
            margin: $override->margin ?? $this->margin,
            textTransform: $override->textTransform ?? $this->textTransform,
            customProperties: array_merge($this->customProperties, $override->customProperties)
        );
    }
}