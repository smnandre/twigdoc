<?php

declare(strict_types=1);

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
    public function it_generates_markdown_for_template_with_variables(): void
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
    public function it_generates_markdown_for_template_without_variables(): void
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
    public function it_generates_markdown_for_template_without_description(): void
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
    public function it_shows_optional_variables(): void
    {
        $definition = new TemplateDefinition(
            'templates/test.twig',
            ['email' => new Variable('email', 'string', false, 'Optional email')]
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringContainsString('| `$email` | `string` | No | Optional email |', $markdown);
    }

    #[Test]
    public function it_generates_index_with_multiple_templates(): void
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
    public function it_generates_index_with_no_templates(): void
    {
        $markdown = $this->generator->generateIndex([]);

        $this->assertStringContainsString('# Template Documentation', $markdown);
        $this->assertStringContainsString('_No documented templates found._', $markdown);
    }

    #[Test]
    public function it_generates_correct_markdown_links(): void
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
    public function it_handles_array_types_in_table(): void
    {
        $definition = new TemplateDefinition(
            'templates/test.twig',
            ['items' => new Variable('items', 'Product[]', true, 'Product list')]
        );

        $markdown = $this->generator->generateTemplate($definition);

        $this->assertStringContainsString('| `$items` | `Product[]` | Yes | Product list |', $markdown);
    }
}
