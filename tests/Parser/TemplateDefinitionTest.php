<?php

declare(strict_types=1);

/*
 * This file is part of the smnandre/twigdoc package.
 *
 * (c) Simon Andre <smn.andre@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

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
    public function itExposesConstructorArguments(): void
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
    public function itDefaultsOptionalArguments(): void
    {
        $definition = new TemplateDefinition('templates/empty.twig');

        $this->assertSame('templates/empty.twig', $definition->path);
        $this->assertSame([], $definition->variables);
        $this->assertNull($definition->description);
        $this->assertSame([], $definition->blocks);
        $this->assertSame([], $definition->macros);
    }

    #[Test]
    public function itExposesBlockAndMacroDocumentation(): void
    {
        $definition = new TemplateDefinition(
            'templates/layout.twig',
            [],
            null,
            ['content' => 'Renders the page body.'],
            ['input' => 'Renders an HTML input.'],
        );

        $this->assertSame(['content' => 'Renders the page body.'], $definition->blocks);
        $this->assertSame(['input' => 'Renders an HTML input.'], $definition->macros);
    }
}
