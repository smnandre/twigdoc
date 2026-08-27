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

namespace TwigDoc\Tests\Generator;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TwigDoc\Generator\MarkdownGenerator;
use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Parser\Variable;

#[CoversClass(MarkdownGenerator::class)]
final class MarkdownGeneratorTest extends TestCase
{
    private MarkdownGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new MarkdownGenerator();
    }

    #[Test]
    public function itGeneratesMarkdownForTemplateWithVariables(): void
    {
        $definition = new TemplateDefinition(
            'templates/user/profile.twig',
            [
                'username' => new Variable('username', 'string', true, 'User display name'),
                'age' => new Variable('age', 'int', true),
            ],
            'User profile template'
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringContainsString('# templates/user/profile.twig', $markdown);
        $this->assertStringContainsString('User profile template', $markdown);
        $this->assertStringContainsString('## Variables', $markdown);
        $this->assertStringContainsString('| `$username` | `string` | Yes | User display name |', $markdown);
        $this->assertStringContainsString('| `$age` | `int` | Yes | - |', $markdown);
    }

    #[Test]
    public function itGeneratesMarkdownForTemplateWithoutVariables(): void
    {
        $definition = new TemplateDefinition(
            'templates/simple.twig',
            [],
            'Simple template'
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringContainsString('# templates/simple.twig', $markdown);
        $this->assertStringContainsString('Simple template', $markdown);
        $this->assertStringContainsString('_No documented variables._', $markdown);
    }

    #[Test]
    public function itGeneratesMarkdownForTemplateWithoutDescription(): void
    {
        $definition = new TemplateDefinition(
            'templates/test.twig',
            ['name' => new Variable('name', 'string', true)]
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringContainsString('# templates/test.twig', $markdown);
        $this->assertStringNotContainsString('User profile template', $markdown);
        $this->assertStringContainsString('## Variables', $markdown);
    }

    #[Test]
    public function itShowsOptionalVariables(): void
    {
        $definition = new TemplateDefinition(
            'templates/test.twig',
            ['email' => new Variable('email', 'string', false, 'Optional email')]
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringContainsString('| `$email` | `string` | No | Optional email |', $markdown);
    }

    #[Test]
    public function itGeneratesIndexWithMultipleTemplates(): void
    {
        $definitions = [
            new TemplateDefinition(
                'templates/user/profile.twig',
                ['username' => new Variable('username', 'string', true)],
                'User profile'
            ),
            new TemplateDefinition(
                'templates/product/list.twig',
                [
                    'products' => new Variable('products', 'Product[]', true),
                    'title' => new Variable('title', 'string', true),
                ]
            ),
        ];

        $markdown = $this->generator->generateIndex($definitions);

        $this->assertStringContainsString('# Template Documentation', $markdown);
        $this->assertStringContainsString('## Templates', $markdown);
        $this->assertStringContainsString('templates/user/profile.twig', $markdown);
        $this->assertStringContainsString('templates/product/list.twig', $markdown);
        $this->assertStringContainsString('User profile', $markdown);
        $this->assertStringContainsString('No description', $markdown);
        $this->assertStringContainsString('(1 variables)', $markdown);
        $this->assertStringContainsString('(2 variables)', $markdown);
    }

    #[Test]
    public function itGeneratesIndexWithNoTemplates(): void
    {
        $markdown = $this->generator->generateIndex([]);

        $this->assertStringContainsString('# Template Documentation', $markdown);
        $this->assertStringContainsString('_No documented templates found._', $markdown);
    }

    #[Test]
    public function itGeneratesCorrectMarkdownLinks(): void
    {
        $definitions = [
            new TemplateDefinition(
                'templates/user/profile.twig',
                ['name' => new Variable('name', 'string', true)],
                'Profile'
            ),
        ];

        $markdown = $this->generator->generateIndex($definitions);

        $this->assertStringContainsString('[templates/user/profile.twig](user/profile.md)', $markdown);
    }

    #[Test]
    public function itHandlesArrayTypesInTable(): void
    {
        $definition = new TemplateDefinition(
            'templates/test.twig',
            ['items' => new Variable('items', 'Product[]', true, 'Product list')]
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringContainsString('| `$items` | `Product[]` | Yes | Product list |', $markdown);
    }

    #[Test]
    public function itRendersBlockAndMacroDocumentation(): void
    {
        $definition = new TemplateDefinition(
            'templates/layout.twig',
            [],
            null,
            ['content' => "Displays the main content.\nRendered between the header and the footer."],
            ['input' => 'Renders an HTML input.'],
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringContainsString('## Blocks', $markdown);
        $this->assertStringContainsString('| `content` | Displays the main content. Rendered between the header and the footer. |', $markdown);
        $this->assertStringContainsString('## Macros', $markdown);
        $this->assertStringContainsString('| `input` | Renders an HTML input. |', $markdown);
    }

    #[Test]
    public function itOmitsBlockAndMacroSectionsWhenThereIsNothingToShow(): void
    {
        $definition = new TemplateDefinition(
            'templates/test.twig',
            ['items' => new Variable('items', 'Product[]')]
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringNotContainsString('## Blocks', $markdown);
        $this->assertStringNotContainsString('## Macros', $markdown);
    }
}
