<?php

declare(strict_types=1);

namespace TwigDoc\Parser;

final readonly class TemplateDefinition
{
    /**
     * @param array<string, Variable> $variables
     */
    public function __construct(
        public string $path,
        public array $variables = [],
        public ?string $description = null,
    ) {}
}
