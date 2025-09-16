<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\Resolver\BuiltinThemeResolver;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;
use UbertechZa\AsciidoctorWrapper\Contracts\ThemeResolverInterface;

it('can resolve default theme', function () {
    $resolver = new BuiltinThemeResolver();
    
    $theme = $resolver->resolveBuiltinTheme('default');
    
    expect($theme)->toBeInstanceOf(ThemeStyle::class)
        ->and($theme->name)->toBe('default')
        ->and($theme->colors)->toBeInstanceOf(ColorStyle::class);
});

it('can resolve default-for-print theme', function () {
    $resolver = new BuiltinThemeResolver();
    
    $theme = $resolver->resolveBuiltinTheme('default-for-print');
    
    expect($theme)->toBeInstanceOf(ThemeStyle::class)
        ->and($theme->name)->toBe('default-for-print')
        ->and($theme->extends)->toBe('default'); // extends default
});

it('can resolve default-with-fallback-font theme', function () {
    $resolver = new BuiltinThemeResolver();
    
    $theme = $resolver->resolveBuiltinTheme('default-with-fallback-font');
    
    expect($theme)->toBeInstanceOf(ThemeStyle::class)
        ->and($theme->name)->toBe('default-with-fallback-font')
        ->and($theme->extends)->toBe('default');
});

it('throws exception for unknown builtin theme', function () {
    $resolver = new BuiltinThemeResolver();
    
    expect(fn () => $resolver->resolveBuiltinTheme('nonexistent'))
        ->toThrow(InvalidArgumentException::class, 'Unknown builtin theme');
});

it('can check if theme is builtin', function () {
    $resolver = new BuiltinThemeResolver();
    
    expect($resolver->isBuiltinTheme('default'))->toBeTrue()
        ->and($resolver->isBuiltinTheme('default-for-print'))->toBeTrue()
        ->and($resolver->isBuiltinTheme('custom-theme'))->toBeFalse();
});

it('can get list of builtin themes', function () {
    $resolver = new BuiltinThemeResolver();
    
    $themes = $resolver->getBuiltinThemes();
    
    expect($themes)->toBeArray()
        ->and($themes)->toContain('default')
        ->and($themes)->toContain('default-for-print')
        ->and($themes)->toContain('default-with-fallback-font');
});

it('can configure enabled builtin themes', function () {
    $resolver = new BuiltinThemeResolver([
        'default' => true,
        'default-for-print' => false
    ]);
    
    expect($resolver->isBuiltinTheme('default'))->toBeTrue()
        ->and($resolver->isBuiltinTheme('default-for-print'))->toBeFalse();
});

it('implements theme resolver interface', function () {
    $resolver = new BuiltinThemeResolver();
    
    expect($resolver)->toBeInstanceOf(ThemeResolverInterface::class);
});