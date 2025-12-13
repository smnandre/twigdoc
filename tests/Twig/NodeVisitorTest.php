<?php

declare(strict_types=1);

namespace TwigDoc\Tests\Twig;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Node\BodyNode;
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
    public function it_has_zero_priority(): void
    {
        $this->assertSame(0, $this->visitor->getPriority());
    }

    #[Test]
    public function it_returns_node_unchanged_in_leave_node(): void
    {
        $node = new Node();

        $result = $this->visitor->leaveNode($node, $this->env);

        $this->assertSame($node, $result);
    }

    #[Test]
    public function it_returns_non_module_node_unchanged(): void
    {
        $node = new Node();

        $result = $this->visitor->enterNode($node, $this->env);

        $this->assertSame($node, $result);
    }

    #[Test]
    public function it_ignores_module_node_without_source_context(): void
    {
        $source = new Source('{# noop #}', 'empty.twig');
        $moduleNode = new ModuleNode(new BodyNode(), null, new Node(), new Node(), new Node(), null, $source);

        $property = new ReflectionProperty(Node::class, 'sourceContext');
        $property->setAccessible(true);
        $property->setValue($moduleNode, null);

        $result = $this->visitor->enterNode($moduleNode, $this->env);

        $this->assertSame($moduleNode, $result);
        $this->assertFalse($moduleNode->hasAttribute('twigdoc_definition'));
    }

    #[Test]
    public function it_processes_module_node_with_documentation(): void
    {
        $source = new Source('{# @var string $name #}<h1>{{ name }}</h1>', 'test.twig');
        $moduleNode = new ModuleNode(new BodyNode(), null, new Node(), new Node(), new Node(), null, $source);

        $result = $this->visitor->enterNode($moduleNode, $this->env);

        $this->assertSame($moduleNode, $result);
        $this->assertTrue($moduleNode->hasAttribute('twigdoc_definition'));
        $definition = $moduleNode->getAttribute('twigdoc_definition');
        assert($definition instanceof TemplateDefinition);
        $this->assertSame('test.twig', $definition->path);
        $this->assertArrayHasKey('name', $definition->variables);
    }

    #[Test]
    public function it_handles_module_node_without_documentation(): void
    {
        $source = new Source('<h1>No documentation</h1>', 'test.twig');
        $moduleNode = new ModuleNode(new BodyNode(), null, new Node(), new Node(), new Node(), null, $source);

        $result = $this->visitor->enterNode($moduleNode, $this->env);

        $this->assertSame($moduleNode, $result);
        $this->assertFalse($moduleNode->hasAttribute('twigdoc_definition'));
    }
}
