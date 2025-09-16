<?php

declare(strict_types=1);

use UbertechZa\AsciidoctorWrapper\AsciidoctorWrapper;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;
use UbertechZa\AsciidoctorWrapper\Contracts\ExecutorInterface;

beforeEach(function () {
    $this->tempDir = sys_get_temp_dir() . '/asciidoctor-wrapper-tests';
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

it('can be instantiated with default executables', function () {
    $wrapper = new AsciidoctorWrapper();
    
    expect($wrapper)->toBeInstanceOf(AsciidoctorWrapper::class)
        ->and($wrapper->getAsciidoctorPath())->toBe('asciidoctor')
        ->and($wrapper->getAsciidoctorPdfPath())->toBe('asciidoctor-pdf');
});

it('can be instantiated with custom executable paths', function () {
    $wrapper = new AsciidoctorWrapper(
        asciidoctorPath: '/usr/local/bin/asciidoctor',
        asciidoctorPdfPath: '/usr/local/bin/asciidoctor-pdf'
    );
    
    expect($wrapper->getAsciidoctorPath())->toBe('/usr/local/bin/asciidoctor')
        ->and($wrapper->getAsciidoctorPdfPath())->toBe('/usr/local/bin/asciidoctor-pdf');
});

it('can check if executables are available', function () {
    $wrapper = new AsciidoctorWrapper();
    
    // Mock the executor to return availability
    $executor = Mockery::mock(ExecutorInterface::class);
    $executor->shouldReceive('isExecutableAvailable')
        ->with('asciidoctor')
        ->andReturn(true);
    $executor->shouldReceive('isExecutableAvailable')
        ->with('asciidoctor-pdf')
        ->andReturn(false);
    
    $wrapper->setExecutor($executor);
    
    expect($wrapper->isAsciidoctorAvailable())->toBeTrue()
        ->and($wrapper->isAsciidoctorPdfAvailable())->toBeFalse();
});

it('can convert document to HTML', function () {
    $inputFile = $this->tempDir . '/test.adoc';
    $outputFile = $this->tempDir . '/test.html';
    
    file_put_contents($inputFile, "= Test Document\n\nThis is a test.");
    
    $executor = Mockery::mock(ExecutorInterface::class);
    $executor->shouldReceive('execute')
        ->once()
        ->with('asciidoctor', Mockery::type('array'))
        ->andReturn(['success' => true, 'output' => '', 'exit_code' => 0]);
    
    $wrapper = new AsciidoctorWrapper();
    $wrapper->setExecutor($executor);
    
    $result = $wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'html'
    );
    
    expect($result)->toHaveKeys(['success', 'output', 'exit_code'])
        ->and($result['success'])->toBeTrue();
});

it('can convert document to PDF', function () {
    $inputFile = $this->tempDir . '/test.adoc';
    $outputFile = $this->tempDir . '/test.pdf';
    
    file_put_contents($inputFile, "= Test Document\n\nThis is a test.");
    
    $executor = Mockery::mock(ExecutorInterface::class);
    $executor->shouldReceive('execute')
        ->once()
        ->with('asciidoctor-pdf', Mockery::type('array'))
        ->andReturn(['success' => true, 'output' => '', 'exit_code' => 0]);
    
    $wrapper = new AsciidoctorWrapper();
    $wrapper->setExecutor($executor);
    
    $result = $wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'pdf'
    );
    
    expect($result)->toHaveKeys(['success', 'output', 'exit_code'])
        ->and($result['success'])->toBeTrue();
});

it('can convert with theme configuration', function () {
    $inputFile = $this->tempDir . '/test.adoc';
    $outputFile = $this->tempDir . '/test.pdf';
    $themeFile = $this->tempDir . '/theme.yml';
    
    file_put_contents($inputFile, "= Test Document\n\nThis is a test.");
    
    $theme = new ThemeStyle(
        name: 'test-theme',
        colors: new ColorStyle('#000', '#111', '#222', '#333', '#fff')
    );
    
    $executor = Mockery::mock(ExecutorInterface::class);
    $executor->shouldReceive('execute')
        ->once()
        ->with('asciidoctor-pdf', \Mockery::on(function ($args) {
            return is_array($args) && in_array('-o', $args);
        }))
        ->andReturn(['success' => true, 'output' => '', 'exit_code' => 0]);
    
    $wrapper = new AsciidoctorWrapper();
    $wrapper->setExecutor($executor);
    
    $result = $wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'pdf',
        theme: $theme
    );
    
    expect($result['success'])->toBeTrue();
});

it('throws exception when input file does not exist', function () {
    $wrapper = new AsciidoctorWrapper();
    
    expect(fn () => $wrapper->convert(
        input: '/nonexistent/file.adoc',
        output: '/tmp/output.html',
        format: 'html'
    ))->toThrow(InvalidArgumentException::class, 'Input file not found');
});

it('throws exception for unsupported format', function () {
    $inputFile = $this->tempDir . '/test.adoc';
    file_put_contents($inputFile, "= Test");
    
    $wrapper = new AsciidoctorWrapper();
    
    expect(fn () => $wrapper->convert(
        input: $inputFile,
        output: '/tmp/output.xyz',
        format: 'unsupported'
    ))->toThrow(InvalidArgumentException::class, 'Unsupported output format');
});

it('can get supported formats', function () {
    $wrapper = new AsciidoctorWrapper();
    $formats = $wrapper->getSupportedFormats();
    
    expect($formats)->toBeArray()
        ->and($formats)->toContain('html')
        ->and($formats)->toContain('pdf')
        ->and($formats)->toContain('docx');
});

it('can set additional attributes', function () {
    $inputFile = $this->tempDir . '/test.adoc';
    $outputFile = $this->tempDir . '/test.html';
    
    file_put_contents($inputFile, "= Test Document");
    
    $executor = Mockery::mock(ExecutorInterface::class);
    $executor->shouldReceive('execute')
        ->once()
        ->with('asciidoctor', \Mockery::on(function ($args) {
            return is_array($args) && in_array('-a', $args) && in_array('toc=left', $args);
        }))
        ->andReturn(['success' => true, 'output' => '', 'exit_code' => 0]);
    
    $wrapper = new AsciidoctorWrapper();
    $wrapper->setExecutor($executor);
    
    $result = $wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'html',
        attributes: ['toc' => 'left', 'numbered' => true]
    );
    
    expect($result['success'])->toBeTrue();
});

it('can enable safe mode', function () {
    $inputFile = $this->tempDir . '/test.adoc';
    $outputFile = $this->tempDir . '/test.html';
    
    file_put_contents($inputFile, "= Test Document");
    
    $executor = Mockery::mock(ExecutorInterface::class);
    $executor->shouldReceive('execute')
        ->once()
        ->with('asciidoctor', \Mockery::on(function ($args) {
            return is_array($args) && in_array('--safe-mode=safe', $args);
        }))
        ->andReturn(['success' => true, 'output' => '', 'exit_code' => 0]);
    
    $wrapper = new AsciidoctorWrapper();
    $wrapper->setExecutor($executor);
    
    $result = $wrapper->convert(
        input: $inputFile,
        output: $outputFile,
        format: 'html',
        safeMode: 'safe'
    );
    
    expect($result['success'])->toBeTrue();
});