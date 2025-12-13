<?php

declare(strict_types=1);

namespace TwigDoc\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TwigDoc\TwigDoc;
use TwigDoc\Twig\TwigDocExtension;

#[CoversClass(TwigDoc::class)]
final class TwigDocTest extends TestCase
{
    #[Test]
    public function it_creates_extension_with_validation_enabled(): void
    {
        $extension = TwigDoc::extension(true);

        $this->assertInstanceOf(TwigDocExtension::class, $extension);
        $this->assertNotEmpty($extension->getNodeVisitors());
    }

    #[Test]
    public function it_creates_extension_with_validation_disabled(): void
    {
        $extension = TwigDoc::extension(false);

        $this->assertInstanceOf(TwigDocExtension::class, $extension);
        $this->assertEmpty($extension->getNodeVisitors());
    }

    #[Test]
    public function it_parses_template_file(): void
    {
        $templatePath = __DIR__ . '/fixtures/templates/example.twig';

        $definition = TwigDoc::parse($templatePath);

        $this->assertNotNull($definition);
        $this->assertSame($templatePath, $definition->path);
        $this->assertArrayHasKey('username', $definition->variables);
        $this->assertArrayHasKey('age', $definition->variables);
        $this->assertArrayHasKey('email', $definition->variables);
        $this->assertArrayHasKey('products', $definition->variables);
    }

    #[Test]
    public function it_returns_null_for_nonexistent_file(): void
    {
        $definition = TwigDoc::parse('/nonexistent/file.twig');

        $this->assertNull($definition);
    }

    #[Test]
    public function it_validates_template_with_correct_context(): void
    {
        $templatePath = __DIR__ . '/fixtures/templates/example.twig';

        $this->expectNotToPerformAssertions();
        TwigDoc::validate($templatePath, [
            'username' => 'John',
            'age' => 30,
            'email' => 'john@example.com',
            'products' => [],
        ]);
    }

    #[Test]
    public function it_throws_exception_for_missing_required_variable(): void
    {
        $templatePath = __DIR__ . '/fixtures/templates/example.twig';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Required variable "$username"');

        TwigDoc::validate($templatePath, [
            'age' => 30,
        ]);
    }

    #[Test]
    public function it_allows_missing_optional_variables(): void
    {
        $templatePath = __DIR__ . '/fixtures/templates/example.twig';

        $this->expectNotToPerformAssertions();
        TwigDoc::validate($templatePath, [
            'username' => 'John',
            'age' => 30,
            // email is optional, can be omitted
            'products' => [],
        ]);
    }

    #[Test]
    public function it_does_not_validate_template_without_documentation(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'twig');
        file_put_contents($tempFile, '<h1>No documentation</h1>');

        $this->expectNotToPerformAssertions();
        TwigDoc::validate($tempFile, []);

        unlink($tempFile);
    }
}
