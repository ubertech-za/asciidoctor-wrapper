<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Contracts;

interface StyleConfigInterface
{
    /**
     * Convert the style configuration to an array.
     */
    public function toArray(): array;

    /**
     * Create an instance from an array.
     */
    public static function fromArray(array $data): static;
}