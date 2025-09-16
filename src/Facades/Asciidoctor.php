<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Laravel facade for AsciidoctorWrapper.
 */
class Asciidoctor extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'asciidoctor-wrapper';
    }
}