<?php

declare(strict_types=1);

namespace TwigDoc\Tests\Parser;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TwigDoc\Parser\Variable;

#[CoversClass(Variable::class)]
final class VariableTest extends TestCase
{
    #[Test]
    public function it_exposes_constructor_arguments(): void
    {
        $variable = new Variable('username', 'string', false, 'The display name');

        $this->assertSame('username', $variable->name);
        $this->assertSame('string', $variable->type);
        $this->assertFalse($variable->required);
        $this->assertSame('The display name', $variable->description);
    }

    #[Test]
    public function it_defaults_optional_arguments(): void
    {
        $variable = new Variable('username', 'string');

        $this->assertSame('username', $variable->name);
        $this->assertSame('string', $variable->type);
        $this->assertTrue($variable->required);
        $this->assertNull($variable->description);
    }
}
