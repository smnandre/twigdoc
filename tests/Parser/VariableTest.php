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
use TwigDoc\Parser\Variable;

#[CoversClass(Variable::class)]
final class VariableTest extends TestCase
{
    #[Test]
    public function itExposesConstructorArguments(): void
    {
        $variable = new Variable('username', 'string', false, 'The display name');

        $this->assertSame('username', $variable->name);
        $this->assertSame('string', $variable->type);
        $this->assertFalse($variable->required);
        $this->assertSame('The display name', $variable->description);
    }

    #[Test]
    public function itDefaultsOptionalArguments(): void
    {
        $variable = new Variable('username', 'string');

        $this->assertSame('username', $variable->name);
        $this->assertSame('string', $variable->type);
        $this->assertTrue($variable->required);
        $this->assertNull($variable->description);
    }
}
