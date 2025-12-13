<?php

declare(strict_types=1);

namespace TwigDoc\Tests\Twig;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TwigDoc\Twig\NodeVisitor;
use TwigDoc\Twig\TwigDocExtension;

#[CoversClass(TwigDocExtension::class)]
final class TwigDocExtensionTest extends TestCase
{
    #[Test]
    public function it_returns_node_visitors_when_validation_enabled(): void
    {
        $extension = new TwigDocExtension(true);

        $visitors = $extension->getNodeVisitors();

        $this->assertCount(1, $visitors);
        $this->assertInstanceOf(NodeVisitor::class, $visitors[0]);
    }

    #[Test]
    public function it_returns_no_node_visitors_when_validation_disabled(): void
    {
        $extension = new TwigDocExtension(false);

        $visitors = $extension->getNodeVisitors();

        $this->assertEmpty($visitors);
    }

    #[Test]
    public function it_enables_validation_by_default(): void
    {
        $extension = new TwigDocExtension();

        $visitors = $extension->getNodeVisitors();

        $this->assertNotEmpty($visitors);
    }
}
