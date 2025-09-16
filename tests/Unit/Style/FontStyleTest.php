<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\Style\FontStyle;

it('can create a font style with default values', function () {
    $font = new FontStyle('Inter');
    
    expect($font->family)->toBe('Inter')
        ->and($font->size)->toBe('11pt')
        ->and($font->weight)->toBe('normal')
        ->and($font->style)->toBe('normal')
        ->and($font->regularPath)->toBeNull()
        ->and($font->boldPath)->toBeNull()
        ->and($font->italicPath)->toBeNull();
});

it('can create a font style with custom values', function () {
    $font = new FontStyle(
        family: 'JetBrains Mono',
        size: '14pt',
        weight: 'bold',
        style: 'italic',
        regularPath: '/fonts/regular.ttf',
        boldPath: '/fonts/bold.ttf',
        italicPath: '/fonts/italic.ttf'
    );
    
    expect($font->family)->toBe('JetBrains Mono')
        ->and($font->size)->toBe('14pt')
        ->and($font->weight)->toBe('bold')
        ->and($font->style)->toBe('italic')
        ->and($font->regularPath)->toBe('/fonts/regular.ttf')
        ->and($font->boldPath)->toBe('/fonts/bold.ttf')
        ->and($font->italicPath)->toBe('/fonts/italic.ttf');
});

it('can convert font style to array', function () {
    $font = new FontStyle(
        family: 'Arial',
        size: '12pt',
        weight: 'bold',
        regularPath: '/fonts/arial.ttf'
    );
    
    $array = $font->toArray();
    
    expect($array)->toHaveKeys(['family', 'size', 'weight', 'style', 'regularPath', 'boldPath', 'italicPath'])
        ->and($array['family'])->toBe('Arial')
        ->and($array['size'])->toBe('12pt')
        ->and($array['weight'])->toBe('bold')
        ->and($array['regularPath'])->toBe('/fonts/arial.ttf');
});

it('can create font style from array', function () {
    $data = [
        'family' => 'Helvetica',
        'size' => '16pt',
        'weight' => 'light',
        'style' => 'normal',
        'regularPath' => '/fonts/helvetica-regular.ttf'
    ];
    
    $font = FontStyle::fromArray($data);
    
    expect($font->family)->toBe('Helvetica')
        ->and($font->size)->toBe('16pt')
        ->and($font->weight)->toBe('light')
        ->and($font->regularPath)->toBe('/fonts/helvetica-regular.ttf');
});