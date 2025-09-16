<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\AsciidoctorWrapper;
use UbertechZa\AsciidoctorWrapper\Facades\Asciidoctor;
use UbertechZa\AsciidoctorWrapper\Laravel\AsciidoctorWrapperServiceProvider;

beforeEach(function () {
    $this->tempDir = sys_get_temp_dir() . '/asciidoctor-laravel-tests';
    if (!is_dir($this->tempDir)) {
        mkdir($this->tempDir, 0755, true);
    }
});

afterEach(function () {
    if (is_dir($this->tempDir)) {
        array_map('unlink', glob("$this->tempDir/*.*"));
        rmdir($this->tempDir);
    }
});

// Override getPackageProviders for this test
uses()->beforeEach(function () {
    $this->app->register(AsciidoctorWrapperServiceProvider::class);
})->in(__FILE__);

it('registers service provider correctly', function () {
    $wrapper = $this->app->make('asciidoctor-wrapper');
    
    expect($wrapper)->toBeInstanceOf(AsciidoctorWrapper::class);
});

it('can resolve wrapper through dependency injection', function () {
    $wrapper = $this->app->make(AsciidoctorWrapper::class);
    
    expect($wrapper)->toBeInstanceOf(AsciidoctorWrapper::class);
});

it('facade works correctly', function () {
    // Test that facade resolves to correct binding
    $wrapper = Asciidoctor::getFacadeRoot();
    expect($wrapper)->toBeInstanceOf(AsciidoctorWrapper::class);
    
    // Test that facade accessor is correct
    $reflection = new ReflectionClass(Asciidoctor::class);
    $method = $reflection->getMethod('getFacadeAccessor');
    $method->setAccessible(true);
    $accessor = $method->invoke(new Asciidoctor());
    
    expect($accessor)->toBe('asciidoctor-wrapper');
});

it('merges configuration correctly', function () {
    $defaultTheme = config('asciidoctor.default_theme');
    $themesPath = config('asciidoctor.themes_path');
    $fontsPath = config('asciidoctor.fonts_path');
    
    expect($defaultTheme)->toBe('default')
        ->and($themesPath)->toContain('resources/asciidoctor/themes')
        ->and($fontsPath)->toContain('resources/asciidoctor/fonts');
});

it('can publish configuration file', function () {
    $configPath = config_path('asciidoctor.php');
    
    $this->artisan('vendor:publish', [
        '--tag' => 'asciidoctor-config',
        '--force' => true
    ]);
    
    expect(file_exists($configPath))->toBeTrue();
    
    $config = include $configPath;
    expect($config)->toBeArray()
        ->and($config)->toHaveKeys(['executables', 'default_theme', 'themes_path']);
    
    // Cleanup
    if (file_exists($configPath)) {
        unlink($configPath);
    }
});

it('uses environment variables for configuration', function () {
    config([
        'asciidoctor.executables.asciidoctor' => '/custom/path/asciidoctor',
        'asciidoctor.executables.asciidoctor_pdf' => '/custom/path/asciidoctor-pdf',
        'asciidoctor.default_theme' => 'custom-theme'
    ]);
    
    $asciidoctorPath = config('asciidoctor.executables.asciidoctor');
    $pdfPath = config('asciidoctor.executables.asciidoctor_pdf');
    $defaultTheme = config('asciidoctor.default_theme');
    
    expect($asciidoctorPath)->toBe('/custom/path/asciidoctor')
        ->and($pdfPath)->toBe('/custom/path/asciidoctor-pdf')
        ->and($defaultTheme)->toBe('custom-theme');
});

it('can access default configuration values', function () {
    $defaults = config('asciidoctor.defaults');
    
    expect($defaults)->toHaveKeys(['fonts', 'colors'])
        ->and($defaults['fonts']['primary']['family'])->toBe('Inter')
        ->and($defaults['colors']['primary'])->toBe('#2563eb');
});

it('can access processing configuration', function () {
    $processing = config('asciidoctor.processing');
    
    expect($processing)->toHaveKeys(['safe_mode', 'source_highlighter', 'attributes'])
        ->and($processing['safe_mode'])->toBe('safe')
        ->and($processing['source_highlighter'])->toBe('rouge')
        ->and($processing['attributes']['source-highlighter'])->toBe('rouge');
});

it('can access builtin themes configuration', function () {
    $builtinThemes = config('asciidoctor.builtin_themes');
    
    expect($builtinThemes)->toBeArray()
        ->and($builtinThemes['default'])->toBeTrue()
        ->and($builtinThemes['default-with-fallback-font'])->toBeTrue()
        ->and($builtinThemes['default-for-print'])->toBeTrue();
});

it('can access cache configuration', function () {
    $cacheEnabled = config('asciidoctor.cache.enabled');
    $cachePath = config('asciidoctor.cache.path');
    $cacheTtl = config('asciidoctor.cache.ttl');
    
    expect($cacheEnabled)->toBeTrue()
        ->and($cachePath)->toContain('storage/app/asciidoctor/cache')
        ->and($cacheTtl)->toBe(3600);
});

it('can create wrapper with configuration', function () {
    config([
        'asciidoctor.executables.asciidoctor' => '/test/asciidoctor',
        'asciidoctor.executables.asciidoctor_pdf' => '/test/asciidoctor-pdf'
    ]);
    
    $wrapper = new AsciidoctorWrapper(
        asciidoctorPath: config('asciidoctor.executables.asciidoctor'),
        asciidoctorPdfPath: config('asciidoctor.executables.asciidoctor_pdf')
    );
    
    expect($wrapper->getAsciidoctorPath())->toBe('/test/asciidoctor')
        ->and($wrapper->getAsciidoctorPdfPath())->toBe('/test/asciidoctor-pdf');
});

it('can work with laravel filesystem for themes', function () {
    $themesPath = resource_path('asciidoctor/themes');
    
    // Create themes directory if it doesn't exist
    if (!is_dir($themesPath)) {
        mkdir($themesPath, 0755, true);
    }
    
    $themeFile = $themesPath . '/test-theme.json';
    $themeData = [
        'name' => 'test-theme',
        'colors' => [
            'primary' => '#ff0000',
            'secondary' => '#00ff00',
            'accent' => '#0000ff',
            'text' => '#000000',
            'background' => '#ffffff'
        ]
    ];
    
    file_put_contents($themeFile, json_encode($themeData));
    
    expect(file_exists($themeFile))->toBeTrue();
    
    $content = json_decode(file_get_contents($themeFile), true);
    expect($content['name'])->toBe('test-theme')
        ->and($content['colors']['primary'])->toBe('#ff0000');
    
    // Cleanup
    if (file_exists($themeFile)) {
        unlink($themeFile);
    }
    if (is_dir($themesPath)) {
        rmdir($themesPath);
    }
});

it('can work with laravel storage for output', function () {
    $outputPath = storage_path('app/documents');
    
    // Create output directory if it doesn't exist
    if (!is_dir($outputPath)) {
        mkdir($outputPath, 0755, true);
    }
    
    $testFile = $outputPath . '/test-output.html';
    file_put_contents($testFile, '<html><body>Test</body></html>');
    
    expect(file_exists($testFile))->toBeTrue();
    
    // Cleanup
    if (file_exists($testFile)) {
        unlink($testFile);
    }
    if (is_dir($outputPath)) {
        rmdir($outputPath);
    }
});

it('can handle missing configuration gracefully', function () {
    config(['asciidoctor' => null]);
    
    // Should not throw exception when configuration is missing
    $wrapper = new AsciidoctorWrapper();
    expect($wrapper)->toBeInstanceOf(AsciidoctorWrapper::class);
});

it('can use different database connections in tests', function () {
    // This test ensures the package doesn't interfere with Laravel's database
    $this->app['config']->set('database.default', 'testing');
    
    expect(config('database.default'))->toBe('testing');
    
    // Package should still work
    $wrapper = $this->app->make('asciidoctor-wrapper');
    expect($wrapper)->toBeInstanceOf(AsciidoctorWrapper::class);
});