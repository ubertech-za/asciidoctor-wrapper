<?php

use Orchestra\Testbench\TestCase;
use UbertechZa\AsciidoctorWrapper\Laravel\AsciidoctorWrapperServiceProvider;

uses(TestCase::class)->in('Feature');

uses(TestCase::class)->in('Unit');

// Set up test environment for Feature tests
uses()->beforeEach(function () {
    // The service provider will be loaded via getPackageProviders()
})->in('Feature');

// Helper function for getting service providers
function getPackageProviders(): array
{
    return [
        AsciidoctorWrapperServiceProvider::class,
    ];
}

// Set up Mockery
uses()->afterEach(function () {
    Mockery::close();
})->in('Unit', 'Feature');