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
use TwigDoc\Parser\AnnotationParser;

#[CoversClass(AnnotationParser::class)]
final class AnnotationParserTest extends TestCase
{
    private AnnotationParser $parser;

    protected function setUp(): void
    {
        $this->parser = new AnnotationParser();
    }

    #[Test]
    public function itParsesSimpleVarAnnotation(): void
    {
        $source = <<<'TWIG'
{# @var string $username #}
<h1>Hello {{ username }}</h1>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $this->assertCount(1, $definition->variables);
        $this->assertArrayHasKey('username', $definition->variables);

        $variable = $definition->variables['username'];
        $this->assertSame('username', $variable->name);
        $this->assertSame('string', $variable->type);
        $this->assertTrue($variable->required);
    }

    #[Test]
    public function itParsesOptionalVariable(): void
    {
        $source = <<<'TWIG'
{# @var ?string $username #}
<h1>Hello {{ username }}</h1>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $variable = $definition->variables['username'];
        $this->assertSame('string', $variable->type);
        $this->assertFalse($variable->required);
    }

    #[Test]
    public function itParsesVariableWithDescription(): void
    {
        $source = <<<'TWIG'
{# @var string $username The user's display name #}
<h1>Hello {{ username }}</h1>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $variable = $definition->variables['username'];
        $this->assertSame("The user's display name", $variable->description);
    }

    #[Test]
    public function itParsesMultipleVariables(): void
    {
        $source = <<<'TWIG'
{#
 # @var string $username
 # @var int $age
 # @var ?array $tags
 #}
<h1>Hello {{ username }}</h1>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $this->assertCount(3, $definition->variables);
        $this->assertArrayHasKey('username', $definition->variables);
        $this->assertArrayHasKey('age', $definition->variables);
        $this->assertArrayHasKey('tags', $definition->variables);
    }

    #[Test]
    public function itReturnsNullForTemplateWithoutAnnotations(): void
    {
        $source = '<h1>Hello World</h1>';

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNull($definition);
    }

    #[Test]
    public function itParsesArrayTypes(): void
    {
        $source = <<<'TWIG'
{# @var Product[] $products #}
{% for product in products %}
    {{ product.name }}
{% endfor %}
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $variable = $definition->variables['products'];
        $this->assertSame('Product[]', $variable->type);
    }

    #[Test]
    public function itParsesBlockDescription(): void
    {
        $source = <<<'TWIG'
{# @block User profile template #}
{# @var string $username #}
<h1>Hello {{ username }}</h1>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $this->assertSame('User profile template', $definition->description);
    }

    #[Test]
    public function itHandlesMultipleComments(): void
    {
        $source = <<<'TWIG'
{# First comment #}
{# @var string $name #}
{# Second comment #}
{# @var int $age #}
<h1>{{ name }}</h1>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $this->assertCount(2, $definition->variables);
        $this->assertArrayHasKey('name', $definition->variables);
        $this->assertArrayHasKey('age', $definition->variables);
    }

    #[Test]
    public function itStoresPathInDefinition(): void
    {
        $source = '{# @var string $x #}<p>{{ x }}</p>';

        $definition = $this->parser->parse($source, 'templates/custom/path.twig');

        $this->assertNotNull($definition);
        $this->assertSame('templates/custom/path.twig', $definition->path);
    }

    #[Test]
    public function itUsesEmptyPathByDefault(): void
    {
        $source = '{# @var string $x #}<p>{{ x }}</p>';

        $definition = $this->parser->parse($source);

        $this->assertNotNull($definition);
        $this->assertSame('', $definition->path);
    }

    #[Test]
    public function itParsesNullableComplexTypes(): void
    {
        $source = '{# @var ?Product[] $products #}<p>test</p>';

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $variable = $definition->variables['products'];
        $this->assertSame('Product[]', $variable->type);
        $this->assertFalse($variable->required);
    }

    #[Test]
    public function itHandlesVariablesWithoutDescription(): void
    {
        $source = '{# @var string $name #}<p>{{ name }}</p>';

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $variable = $definition->variables['name'];
        $this->assertTrue(null === $variable->description || '' === $variable->description);
    }

    #[Test]
    public function itReturnsNullWhenOnlyNonDocumentationCommentsExist(): void
    {
        $source = <<<'TWIG'
{# This is just a comment #}
{# Another regular comment #}
<h1>Hello</h1>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNull($definition);
    }

    #[Test]
    public function itParsesClassTypes(): void
    {
        $source = '{# @var User $user #}<h1>{{ user.name }}</h1>';

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $variable = $definition->variables['user'];
        $this->assertSame('User', $variable->type);
        $this->assertTrue($variable->required);
    }

    #[Test]
    public function itParsesFullyQualifiedClassNames(): void
    {
        $source = '{# @var App\\Entity\\User $user #}<h1>{{ user.name }}</h1>';

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $variable = $definition->variables['user'];
        $this->assertSame('App\\Entity\\User', $variable->type);
    }

    #[Test]
    public function itPreservesVariableOrder(): void
    {
        $source = <<<'TWIG'
{#
 # @var string $first
 # @var int $second
 # @var bool $third
 #}
<p>test</p>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $keys = array_keys($definition->variables);
        $this->assertSame(['first', 'second', 'third'], $keys);
    }

    #[Test]
    public function itHandlesMixedRequiredAndOptionalVariables(): void
    {
        $source = <<<'TWIG'
{#
 # @var string $required
 # @var ?string $optional
 # @var int $alsoRequired
 #}
<p>test</p>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $this->assertTrue($definition->variables['required']->required);
        $this->assertFalse($definition->variables['optional']->required);
        $this->assertTrue($definition->variables['alsoRequired']->required);
    }

    #[Test]
    public function itHandlesLongDescriptionsWithSpecialCharacters(): void
    {
        $source = "{# @var string \$name User's full name (first & last) #}<p>test</p>";

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $variable = $definition->variables['name'];
        $this->assertSame("User's full name (first & last)", $variable->description);
    }

    #[Test]
    public function itParsesBlockAndVariablesInSameComment(): void
    {
        $source = <<<'TWIG'
{#
 # @block Product listing page
 # @var Product[] $products All available products
 # @var string $title Page title
 #}
<h1>{{ title }}</h1>
TWIG;

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $this->assertSame('Product listing page', $definition->description);
        $this->assertCount(2, $definition->variables);
        $this->assertArrayHasKey('products', $definition->variables);
        $this->assertArrayHasKey('title', $definition->variables);
    }

    #[Test]
    public function itReturnsDefinitionWithOnlyBlockAnnotation(): void
    {
        $source = '{# @block Simple template #}<h1>Hello</h1>';

        $definition = $this->parser->parse($source, 'test.twig');

        $this->assertNotNull($definition);
        $this->assertSame('Simple template', $definition->description);
        $this->assertEmpty($definition->variables);
    }
}
