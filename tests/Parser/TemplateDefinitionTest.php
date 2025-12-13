<?php

declare(strict_types=1);

namespace TwigDoc\Tests\Parser;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Parser\Variable;

#[CoversClass(TemplateDefinition::class)]
final class TemplateDefinitionTest extends TestCase
{
    #[Test]
    public function it_exposes_constructor_arguments(): void
    {
        $variables = [
            'user' => new Variable('user', 'App\\User'),
        ];

        $definition = new TemplateDefinition('templates/user.twig', $variables, 'User detail card');

        $this->assertSame('templates/user.twig', $definition->path);
        $this->assertSame($variables, $definition->variables);
        $this->assertSame('User detail card', $definition->description);
    }

    #[Test]
    public function it_defaults_optional_arguments(): void
    {
        $definition = new TemplateDefinition('templates/empty.twig');

        $this->assertSame('templates/empty.twig', $definition->path);
        $this->assertSame([], $definition->variables);
        $this->assertNull($definition->description);
    }
}
