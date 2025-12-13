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
use TwigDoc\Twig\NodeVisitor;
use TwigDoc\Twig\TwigDocExtension;

#[CoversClass(TwigDocExtension::class)]
final class TwigDocExtensionTest extends TestCase
{
    #[Test]
    public function itReturnsNodeVisitorsWhenValidationEnabled(): void
    {
        $extension = new TwigDocExtension(true);

        $visitors = $extension->getNodeVisitors();

        $this->assertCount(1, $visitors);
        $this->assertInstanceOf(NodeVisitor::class, $visitors[0]);
    }

    #[Test]
    public function itReturnsNoNodeVisitorsWhenValidationDisabled(): void
    {
        $extension = new TwigDocExtension(false);

        $visitors = $extension->getNodeVisitors();

        $this->assertEmpty($visitors);
    }

    #[Test]
    public function itEnablesValidationByDefault(): void
    {
        $extension = new TwigDocExtension();

        $visitors = $extension->getNodeVisitors();

        $this->assertNotEmpty($visitors);
    }
}
