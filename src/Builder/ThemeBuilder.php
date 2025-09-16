<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Builder;

use InvalidArgumentException;
use UbertechZa\AsciidoctorWrapper\Style\ThemeStyle;
use UbertechZa\AsciidoctorWrapper\Style\ColorStyle;
use UbertechZa\AsciidoctorWrapper\Style\FontStyle;
use UbertechZa\AsciidoctorWrapper\Style\ElementStyle;
use UbertechZa\AsciidoctorWrapper\Style\CoverPageStyle;

class ThemeBuilder
{
    private ?string $name = null;
    private ?string $extends = null;
    private array $colors = [];
    private array $fonts = [];
    private array $styles = [];
    private ?CoverPageStyle $coverPage = null;

    public function name(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function extending(string $extends): self
    {
        $this->extends = $extends;
        return $this;
    }

    public function withColors(array $colors): self
    {
        $this->colors = array_merge($this->colors, $colors);
        return $this;
    }

    public function withColor(string $name, string $color): self
    {
        $this->colors[$name] = $color;
        return $this;
    }

    public function withFont(string $name, string $family, string $size = '11pt', string $weight = 'normal'): self
    {
        $this->fonts[$name] = new FontStyle($family, $size, $weight);
        return $this;
    }

    public function withElementStyle(string $element, array $styleData): self
    {
        $this->styles[$element] = ElementStyle::fromArray($styleData);
        return $this;
    }

    public function withCoverPage(
        ?string $logoPath = null,
        ?string $logoWidth = null,
        ?string $logoAlign = 'center',
        ?string $titleColor = null,
        ?string $backgroundColor = null
    ): self {
        $this->coverPage = new CoverPageStyle(
            logoPath: $logoPath,
            logoWidth: $logoWidth,
            logoAlign: $logoAlign,
            titleFontColor: $titleColor,
            backgroundColor: $backgroundColor
        );
        return $this;
    }

    public function withAdvancedCoverPage(CoverPageStyle $coverPage): self
    {
        $this->coverPage = $coverPage;
        return $this;
    }

    public function build(): ThemeStyle
    {
        if ($this->name === null) {
            throw new InvalidArgumentException('Theme name is required');
        }

        // Build colors if provided
        $colors = null;
        if (!empty($this->colors)) {
            // Ensure we have all required colors
            $requiredColors = ['primary', 'secondary', 'accent', 'text', 'background'];
            foreach ($requiredColors as $required) {
                if (!isset($this->colors[$required])) {
                    throw new InvalidArgumentException("Missing required color: {$required}");
                }
            }

            $colors = new ColorStyle(
                primary: $this->colors['primary'],
                secondary: $this->colors['secondary'],
                accent: $this->colors['accent'],
                text: $this->colors['text'],
                background: $this->colors['background']
            );
        }

        return new ThemeStyle(
            name: $this->name,
            extends: $this->extends,
            colors: $colors,
            fonts: $this->fonts,
            styles: $this->styles,
            coverPage: $this->coverPage
        );
    }

    public function reset(): self
    {
        $this->name = null;
        $this->extends = null;
        $this->colors = [];
        $this->fonts = [];
        $this->styles = [];
        $this->coverPage = null;
        return $this;
    }

    public static function fromTheme(ThemeStyle $theme): self
    {
        $builder = new self();
        $builder->name = $theme->name;
        $builder->extends = $theme->extends;
        $builder->colors = $theme->colors?->toArray() ?? [];
        $builder->fonts = $theme->fonts;
        $builder->styles = $theme->styles;
        $builder->coverPage = $theme->coverPage;
        
        return $builder;
    }

    // Getters for testing
    public function getName(): ?string
    {
        return $this->name;
    }

    public function getExtends(): ?string
    {
        return $this->extends;
    }

    public function getColors(): array
    {
        return $this->colors;
    }

    public function getFonts(): array
    {
        return $this->fonts;
    }

    public function getStyles(): array
    {
        return $this->styles;
    }
}