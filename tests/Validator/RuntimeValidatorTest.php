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

namespace TwigDoc\Tests\Validator;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Parser\Variable;
use TwigDoc\Validator\RuntimeValidator;

#[CoversClass(RuntimeValidator::class)]
final class RuntimeValidatorTest extends TestCase
{
    private RuntimeValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new RuntimeValidator();
    }

    #[Test]
    public function itValidatesRequiredVariableExists(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', true)]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Required variable "$username"');

        $this->validator->validate($definition, []);
    }

    #[Test]
    public function itAllowsOptionalVariableToBeMissing(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', false)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, []);
    }

    #[Test]
    public function itValidatesStringType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', true)]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('should be of type string but got int');

        $this->validator->validate($definition, ['username' => 123]);
    }

    #[Test]
    public function itValidatesIntType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['age' => new Variable('age', 'int', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['age' => 25]);
    }

    #[Test]
    public function itValidatesArrayType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['tags' => new Variable('tags', 'array', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['tags' => ['php', 'twig']]);
    }

    #[Test]
    public function itValidatesArrayNotation(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['products' => new Variable('products', 'Product[]', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['products' => [new \stdClass()]]);
    }

    #[Test]
    public function itRejectsNonArrayForArrayType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['products' => new Variable('products', 'Product[]', true)]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('should be array but got string');

        $this->validator->validate($definition, ['products' => 'not an array']);
    }

    #[Test]
    public function itAllowsNullForOptionalVariables(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', false)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['username' => null]);
    }

    #[Test]
    public function itRejectsNullForRequiredVariables(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', true)]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Required variable "$username" (type: string) is null');

        $this->validator->validate($definition, ['username' => null]);
    }

    #[Test]
    public function itValidatesBoolType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['active' => new Variable('active', 'bool', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['active' => true]);
    }

    #[Test]
    public function itValidatesFloatType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['price' => new Variable('price', 'float', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['price' => 19.99]);
    }

    #[Test]
    public function itValidatesObjectType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['data' => new Variable('data', 'object', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['data' => new \stdClass()]);
    }

    #[Test]
    public function itValidatesMixedType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['anything' => new Variable('anything', 'mixed', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['anything' => 'can be anything']);
    }

    #[Test]
    public function itValidatesClassInstance(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['exception' => new Variable('exception', 'RuntimeException', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['exception' => new \RuntimeException()]);
    }

    #[Test]
    public function itRejectsWrongClassInstance(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['exception' => new Variable('exception', 'RuntimeException', true)]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('should be of type RuntimeException but got stdClass');

        $this->validator->validate($definition, ['exception' => new \stdClass()]);
    }

    #[Test]
    public function itIncludesTemplatePathInErrorMessages(): void
    {
        $definition = new TemplateDefinition(
            'templates/user/profile.twig',
            ['name' => new Variable('name', 'string', true)]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('in template "templates/user/profile.twig"');

        $this->validator->validate($definition, []);
    }

    #[Test]
    public function itValidatesMultipleVariables(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            [
                'name' => new Variable('name', 'string', true),
                'age' => new Variable('age', 'int', true),
                'active' => new Variable('active', 'bool', true),
            ]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, [
            'name' => 'John',
            'age' => 30,
            'active' => true,
        ]);
    }

    #[Test]
    public function itFailsOnFirstInvalidVariable(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            [
                'name' => new Variable('name', 'string', true),
                'age' => new Variable('age', 'int', true),
            ]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('should be of type string but got int');

        $this->validator->validate($definition, [
            'name' => 123,  // Wrong type
            'age' => 'also wrong',  // Also wrong, but should fail on 'name' first
        ]);
    }

    #[Test]
    public function itValidatesWithExtraContextVariables(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['name' => new Variable('name', 'string', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, [
            'name' => 'John',
            'extra_var_1' => 'allowed',
            'extra_var_2' => 123,
        ]);
    }

    #[Test]
    public function itValidatesBooleanTypeAlias(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['flag' => new Variable('flag', 'boolean', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['flag' => false]);
    }

    #[Test]
    public function itValidatesIntegerTypeAlias(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['count' => new Variable('count', 'integer', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['count' => 42]);
    }

    #[Test]
    public function itValidatesDoubleTypeAlias(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['value' => new Variable('value', 'double', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['value' => 3.14]);
    }

    #[Test]
    public function itValidatesInterfaceType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['iterator' => new Variable('iterator', 'Iterator', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['iterator' => new \ArrayIterator([])]);
    }

    #[Test]
    public function itHandlesUnknownClassTypeGracefully(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['unknown' => new Variable('unknown', 'NonExistentClass', true)]
        );

        // Should accept any object when class doesn't exist
        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['unknown' => new \stdClass()]);
    }

    #[Test]
    public function itRejectsNonObjectForUnknownClass(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['unknown' => new Variable('unknown', 'NonExistentClass', true)]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('should be of type NonExistentClass but got string');

        $this->validator->validate($definition, ['unknown' => 'not an object']);
    }

    #[Test]
    public function itAcceptsIntegersAndFloatsForTheTwigNumberType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            [
                'score' => new Variable('score', 'number'),
                'ratio' => new Variable('ratio', 'number'),
            ]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['score' => 42, 'ratio' => 1.5]);
    }

    #[Test]
    public function itRejectsANonNumberForTheTwigNumberType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['score' => new Variable('score', 'number')]
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('should be of type number but got string');

        $this->validator->validate($definition, ['score' => 'forty two']);
    }

    #[Test]
    public function itAcceptsTraversablesForTheTwigIterableType(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            [
                'rows' => new Variable('rows', 'iterable'),
                'items' => new Variable('items', 'iterable'),
            ]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, [
            'rows' => ['a', 'b'],
            'items' => new \ArrayIterator(['a']),
        ]);
    }

    #[Test]
    public function itValidatesEmptyDefinition(): void
    {
        $definition = new TemplateDefinition('test.twig', []);

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['anything' => 'value']);
    }
}
