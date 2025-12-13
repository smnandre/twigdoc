<?php

declare(strict_types=1);

namespace TwigDoc\Tests\Validator;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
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
    public function it_validates_required_variable_exists(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', true)]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Required variable "$username"');

        $this->validator->validate($definition, []);
    }

    #[Test]
    public function it_allows_optional_variable_to_be_missing(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', false)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, []);
    }

    #[Test]
    public function it_validates_string_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', true)]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('should be of type string but got int');

        $this->validator->validate($definition, ['username' => 123]);
    }

    #[Test]
    public function it_validates_int_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['age' => new Variable('age', 'int', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['age' => 25]);
    }

    #[Test]
    public function it_validates_array_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['tags' => new Variable('tags', 'array', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['tags' => ['php', 'twig']]);
    }

    #[Test]
    public function it_validates_array_notation(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['products' => new Variable('products', 'Product[]', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['products' => [new \stdClass()]]);
    }

    #[Test]
    public function it_rejects_non_array_for_array_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['products' => new Variable('products', 'Product[]', true)]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('should be array but got string');

        $this->validator->validate($definition, ['products' => 'not an array']);
    }

    #[Test]
    public function it_allows_null_for_optional_variables(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', false)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['username' => null]);
    }

    #[Test]
    public function it_rejects_null_for_required_variables(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['username' => new Variable('username', 'string', true)]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Required variable "$username" (type: string) is null');

        $this->validator->validate($definition, ['username' => null]);
    }

    #[Test]
    public function it_validates_bool_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['active' => new Variable('active', 'bool', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['active' => true]);
    }

    #[Test]
    public function it_validates_float_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['price' => new Variable('price', 'float', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['price' => 19.99]);
    }

    #[Test]
    public function it_validates_object_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['data' => new Variable('data', 'object', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['data' => new \stdClass()]);
    }

    #[Test]
    public function it_validates_mixed_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['anything' => new Variable('anything', 'mixed', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['anything' => 'can be anything']);
    }

    #[Test]
    public function it_validates_class_instance(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['exception' => new Variable('exception', 'RuntimeException', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['exception' => new RuntimeException()]);
    }

    #[Test]
    public function it_rejects_wrong_class_instance(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['exception' => new Variable('exception', 'RuntimeException', true)]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('should be of type RuntimeException but got stdClass');

        $this->validator->validate($definition, ['exception' => new \stdClass()]);
    }

    #[Test]
    public function it_includes_template_path_in_error_messages(): void
    {
        $definition = new TemplateDefinition(
            'templates/user/profile.twig',
            ['name' => new Variable('name', 'string', true)]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('in template "templates/user/profile.twig"');

        $this->validator->validate($definition, []);
    }

    #[Test]
    public function it_validates_multiple_variables(): void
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
    public function it_fails_on_first_invalid_variable(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            [
                'name' => new Variable('name', 'string', true),
                'age' => new Variable('age', 'int', true),
            ]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('should be of type string but got int');

        $this->validator->validate($definition, [
            'name' => 123,  // Wrong type
            'age' => 'also wrong',  // Also wrong, but should fail on 'name' first
        ]);
    }

    #[Test]
    public function it_validates_with_extra_context_variables(): void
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
    public function it_validates_boolean_type_alias(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['flag' => new Variable('flag', 'boolean', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['flag' => false]);
    }

    #[Test]
    public function it_validates_integer_type_alias(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['count' => new Variable('count', 'integer', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['count' => 42]);
    }

    #[Test]
    public function it_validates_double_type_alias(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['value' => new Variable('value', 'double', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['value' => 3.14]);
    }

    #[Test]
    public function it_validates_interface_type(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['iterator' => new Variable('iterator', 'Iterator', true)]
        );

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['iterator' => new \ArrayIterator([])]);
    }

    #[Test]
    public function it_handles_unknown_class_type_gracefully(): void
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
    public function it_rejects_non_object_for_unknown_class(): void
    {
        $definition = new TemplateDefinition(
            'test.twig',
            ['unknown' => new Variable('unknown', 'NonExistentClass', true)]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('should be of type NonExistentClass but got string');

        $this->validator->validate($definition, ['unknown' => 'not an object']);
    }

    #[Test]
    public function it_validates_empty_definition(): void
    {
        $definition = new TemplateDefinition('test.twig', []);

        $this->expectNotToPerformAssertions();
        $this->validator->validate($definition, ['anything' => 'value']);
    }
}
