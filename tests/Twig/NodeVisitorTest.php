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

namespace TwigDoc\Tests\Twig;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Node\BodyNode;
use Twig\Node\MacrosNode;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\Source;
use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Twig\NodeVisitor;

#[CoversClass(NodeVisitor::class)]
final class NodeVisitorTest extends TestCase
{
    private NodeVisitor $visitor;
    private Environment $env;

    protected function setUp(): void
    {
        $this->visitor = new NodeVisitor();
        $loader = new ArrayLoader([]);
        $this->env = new Environment($loader);
    }

    #[Test]
    public function itHasZeroPriority(): void
    {
        $this->assertSame(0, $this->visitor->getPriority());
    }

    #[Test]
    public function itReturnsNodeUnchangedInLeaveNode(): void
    {
        $node = new Node();

        $result = $this->visitor->leaveNode($node, $this->env);

        $this->assertSame($node, $result);
    }

    #[Test]
    public function itReturnsNonModuleNodeUnchanged(): void
    {
        $node = new Node();

        $result = $this->visitor->enterNode($node, $this->env);

        $this->assertSame($node, $result);
    }

    #[Test]
    public function itIgnoresModuleNodeWithoutSourceContext(): void
    {
        $source = new Source('{# noop #}', 'empty.twig');
        $moduleNode = new ModuleNode(new BodyNode(), null, new Node(), new MacrosNode(), new Node(), null, $source);

        $property = new \ReflectionProperty(Node::class, 'sourceContext');
        $property->setValue($moduleNode, null);

        $result = $this->visitor->enterNode($moduleNode, $this->env);

        $this->assertSame($moduleNode, $result);
        $this->assertFalse($moduleNode->hasAttribute('twigdoc_definition'));
    }

    #[Test]
    public function itProcessesModuleNodeWithDocumentation(): void
    {
        $source = new Source('{# @var string $name #}<h1>{{ name }}</h1>', 'test.twig');
        $moduleNode = new ModuleNode(new BodyNode(), null, new Node(), new MacrosNode(), new Node(), null, $source);

        $result = $this->visitor->enterNode($moduleNode, $this->env);

        $this->assertSame($moduleNode, $result);
        $this->assertTrue($moduleNode->hasAttribute('twigdoc_definition'));
        $definition = $moduleNode->getAttribute('twigdoc_definition');
        assert($definition instanceof TemplateDefinition);
        $this->assertSame('test.twig', $definition->path);
        $this->assertArrayHasKey('name', $definition->variables);
    }

    #[Test]
    public function itHandlesModuleNodeWithoutDocumentation(): void
    {
        $source = new Source('<h1>No documentation</h1>', 'test.twig');
        $moduleNode = new ModuleNode(new BodyNode(), null, new Node(), new MacrosNode(), new Node(), null, $source);

        $result = $this->visitor->enterNode($moduleNode, $this->env);

        $this->assertSame($moduleNode, $result);
        $this->assertFalse($moduleNode->hasAttribute('twigdoc_definition'));
    }
}
