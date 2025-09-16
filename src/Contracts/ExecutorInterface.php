<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Contracts;

interface ExecutorInterface
{
    /**
     * Execute a command with the given arguments.
     */
    public function execute(string $command, array $args): array;

    /**
     * Check if an executable is available.
     */
    public function isExecutableAvailable(string $executable): bool;
}