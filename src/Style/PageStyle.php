<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Style;

class PageStyle
{
    public function __construct(
        public ?string $size = null,
        public ?array $margin = null
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'size' => $this->size,
            'margin' => $this->margin,
        ]);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            size: $data['size'] ?? null,
            margin: $data['margin'] ?? null
        );
    }
}