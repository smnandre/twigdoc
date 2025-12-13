<?php

declare(strict_types=1);

namespace TwigDoc\Twig;

use Twig\Extension\AbstractExtension;

final class TwigDocExtension extends AbstractExtension
{
    public function __construct(
        private readonly bool $validate = true,
    ) {}

    public function getNodeVisitors(): array
    {
        return $this->validate ? [new NodeVisitor()] : [];
    }
}
