<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Style;

class FontStyle
{
    public function __construct(
        public string $family,
        public string $size = '11pt',
        public string $weight = 'normal',
        public string $style = 'normal',
        public ?string $regularPath = null,
        public ?string $boldPath = null,
        public ?string $italicPath = null
    ) {}

    public function toArray(): array
    {
        return [
            'family' => $this->family,
            'size' => $this->size,
            'weight' => $this->weight,
            'style' => $this->style,
            'regularPath' => $this->regularPath,
            'boldPath' => $this->boldPath,
            'italicPath' => $this->italicPath,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            family: $data['family'],
            size: $data['size'] ?? '11pt',
            weight: $data['weight'] ?? 'normal',
            style: $data['style'] ?? 'normal',
            regularPath: $data['regularPath'] ?? null,
            boldPath: $data['boldPath'] ?? null,
            italicPath: $data['italicPath'] ?? null
        );
    }
}