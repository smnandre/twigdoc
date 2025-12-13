<?php

declare(strict_types=1);

namespace TwigDoc\Parser;

final readonly class Variable
{
    public function __construct(
        public string $name,
        public string $type,
        public bool $required = true,
        public ?string $description = null,
    ) {}
}
