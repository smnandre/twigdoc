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

namespace TwigDoc\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TwigDoc\Twig\TwigDocExtension;
use TwigDoc\TwigDoc;

#[CoversClass(TwigDoc::class)]
final class TwigDocTest extends TestCase
{
    #[Test]
    public function itCreatesExtensionWithValidationEnabled(): void
    {
        $extension = TwigDoc::extension(true);

        $this->assertInstanceOf(TwigDocExtension::class, $extension);
        $this->assertNotEmpty($extension->getNodeVisitors());
    }

    #[Test]
    public function itCreatesExtensionWithValidationDisabled(): void
    {
        $extension = TwigDoc::extension(false);

        $this->assertInstanceOf(TwigDocExtension::class, $extension);
        $this->assertEmpty($extension->getNodeVisitors());
    }

    #[Test]
    public function itParsesTemplateFile(): void
    {
        $templatePath = __DIR__.'/fixtures/templates/example.twig';

        $definition = TwigDoc::parse($templatePath);

        $this->assertNotNull($definition);
        $this->assertSame($templatePath, $definition->path);
        $this->assertArrayHasKey('username', $definition->variables);
        $this->assertArrayHasKey('age', $definition->variables);
        $this->assertArrayHasKey('email', $definition->variables);
        $this->assertArrayHasKey('products', $definition->variables);
    }

    #[Test]
    public function itReturnsNullForNonexistentFile(): void
    {
        $definition = TwigDoc::parse('/nonexistent/file.twig');

        $this->assertNull($definition);
    }

    #[Test]
    public function itValidatesTemplateWithCorrectContext(): void
    {
        $templatePath = __DIR__.'/fixtures/templates/example.twig';

        $this->expectNotToPerformAssertions();
        TwigDoc::validate($templatePath, [
            'username' => 'John',
            'age' => 30,
            'email' => 'john@example.com',
            'products' => [],
        ]);
    }

    #[Test]
    public function itThrowsExceptionForMissingRequiredVariable(): void
    {
        $templatePath = __DIR__.'/fixtures/templates/example.twig';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Required variable "$username"');

        TwigDoc::validate($templatePath, [
            'age' => 30,
        ]);
    }

    #[Test]
    public function itAllowsMissingOptionalVariables(): void
    {
        $templatePath = __DIR__.'/fixtures/templates/example.twig';

        $this->expectNotToPerformAssertions();
        TwigDoc::validate($templatePath, [
            'username' => 'John',
            'age' => 30,
            // email is optional, can be omitted
            'products' => [],
        ]);
    }

    #[Test]
    public function itDoesNotValidateTemplateWithoutDocumentation(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'twig');
        file_put_contents($tempFile, '<h1>No documentation</h1>');

        $this->expectNotToPerformAssertions();
        TwigDoc::validate($tempFile, []);

        unlink($tempFile);
    }
}
