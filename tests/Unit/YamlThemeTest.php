<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\AsciidoctorWrapper;
use UbertechZa\AsciidoctorWrapper\Contracts\ExecutorInterface;

beforeEach(function () {
    $this->tempDir = sys_get_temp_dir() . '/asciidoctor-wrapper-yaml-tests';
    if (!is_dir($this->tempDir)) {
        mkdir($this->tempDir, 0755, true);
    }
    
    // Create a sample YAML theme file
    $this->yamlThemeContent = <<<YAML
---
extends: default-with-fallback-font

page:
  size: A4
  margin: [1in, 1in, 1in, 1in]

base:
  font-family: OpenSans
  font-size: 11
  font-color: 1F2937

heading1:
  font-family: Oswald  
  font-size: 24pt
  font-weight: bold
  color: "#8B6914"
  text-transform: uppercase

header:
  height: 1in
  line-height: 1.2
  vertical-align: middle
  recto:
    center:
      content: "{organization} | *{doctitle}*"
YAML;

    $this->yamlThemeFile = $this->tempDir . '/test-theme.yml';
    file_put_contents($this->yamlThemeFile, $this->yamlThemeContent);
    
    // Create a sample AsciiDoc file
    $this->adocContent = <<<ADOC
= Test Document
:doctype: book
:organization: Test Company

== Chapter 1

This is a test document.
ADOC;

    $this->inputFile = $this->tempDir . '/test.adoc';
    $this->outputFile = $this->tempDir . '/test.pdf';
    file_put_contents($this->inputFile, $this->adocContent);
});

afterEach(function () {
    if (is_dir($this->tempDir)) {
        array_map('unlink', glob("$this->tempDir/*.*"));
        rmdir($this->tempDir);
    }
});

it('can process YAML themes', function () {
    $wrapper = new AsciidoctorWrapper();
    
    // Mock the executor to simulate successful conversion
    $executor = Mockery::mock(ExecutorInterface::class);
    $executor->shouldReceive('execute')
        ->once()
        ->andReturn(['success' => true, 'output' => 'PDF generated successfully']);
    
    // Use reflection to set the mocked executor
    $reflection = new ReflectionClass($wrapper);
    $property = $reflection->getProperty('executor');
    $property->setAccessible(true);
    $property->setValue($wrapper, $executor);
    
    $result = $wrapper->convertWithYamlTheme(
        input: $this->inputFile,
        output: $this->outputFile,
        format: 'pdf',
        yamlThemePath: $this->yamlThemeFile,
        attributes: ['organization' => 'Test Organization']
    );
    
    expect($result)->toBeArray()
        ->and($result['success'])->toBeTrue();
});

it('throws exception for non-existent YAML theme file', function () {
    $wrapper = new AsciidoctorWrapper();
    
    expect(function () use ($wrapper) {
        $wrapper->convertWithYamlTheme(
            input: $this->inputFile,
            output: $this->outputFile,
            format: 'pdf',
            yamlThemePath: '/non/existent/theme.yml'
        );
    })->toThrow(InvalidArgumentException::class, 'Theme file not found');
});

it('throws exception for invalid YAML content', function () {
    // Create invalid YAML file
    $invalidYamlFile = $this->tempDir . '/invalid-theme.yml';
    file_put_contents($invalidYamlFile, "invalid: yaml: content: [unclosed");
    
    $wrapper = new AsciidoctorWrapper();
    
    expect(function () use ($wrapper, $invalidYamlFile) {
        $wrapper->convertWithYamlTheme(
            input: $this->inputFile,
            output: $this->outputFile,
            format: 'pdf',
            yamlThemePath: $invalidYamlFile
        );
    })->toThrow(InvalidArgumentException::class, 'Invalid YAML in theme file');
});

it('generates font catalog for YAML themes', function () {
    $wrapper = new AsciidoctorWrapper();
    
    // Use reflection to access the private method
    $reflection = new ReflectionClass($wrapper);
    $method = $reflection->getMethod('extractFontsFromYamlTheme');
    $method->setAccessible(true);
    
    $themeData = [
        'base' => ['font-family' => 'OpenSans'],
        'heading1' => ['font-family' => 'Oswald'],
        'code' => ['font-family' => 'NotoSansMono']
    ];
    
    $fonts = $method->invoke($wrapper, $themeData);
    
    expect($fonts)->toBeArray()
        ->and($fonts)->toContain('OpenSans', 'Oswald', 'NotoSansMono')
        ->and(count($fonts))->toBe(3);
});

it('extracts fonts from new heading structure', function () {
    $wrapper = new AsciidoctorWrapper();
    
    // Use reflection to access the private method
    $reflection = new ReflectionClass($wrapper);
    $method = $reflection->getMethod('extractFontsFromYamlTheme');
    $method->setAccessible(true);
    
    $themeData = [
        'base' => ['font-family' => 'OpenSans'],
        'heading' => [
            'font-family' => 'Oswald',
            'h1-font-family' => 'CenturyGothic',
            'h2-font-family' => 'Bitter'
        ],
        'code' => ['font-family' => 'NotoSansMono']
    ];
    
    $fonts = $method->invoke($wrapper, $themeData);
    
    expect($fonts)->toBeArray()
        ->and($fonts)->toContain('OpenSans', 'Oswald', 'CenturyGothic', 'Bitter', 'NotoSansMono')
        ->and(count($fonts))->toBe(5);
});