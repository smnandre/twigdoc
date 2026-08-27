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

namespace TwigDoc\Tests\Generator;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TwigDoc\Generator\HtmlGenerator;
use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Parser\Variable;

#[CoversClass(HtmlGenerator::class)]
final class HtmlGeneratorTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/twigdoc_test_'.bin2hex(random_bytes(4));
        if (!mkdir($this->tempDir, 0777, true) && !is_dir($this->tempDir)) {
            $this->markTestSkipped('Could not create temp directory');
        }
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($files as $file) {
            $path = "$dir/$file";
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function testGenerateCreatesFilesWithCorrectContent(): void
    {
        $definitions = [
            new TemplateDefinition(
                'partials/header.twig',
                [
                    'title' => new Variable('title', 'string', true, 'Page title'),
                    'user' => new Variable('user', '?User', false, 'Current user'),
                ],
                'Header template'
            ),
            new TemplateDefinition(
                'home.twig',
                [],
                'Homepage'
            ),
        ];

        $generator = new HtmlGenerator();
        $generator->generate($definitions, $this->tempDir);

        // 1. Assert Files Exist
        $this->assertFileExists($this->tempDir.'/index.html');
        $this->assertFileExists($this->tempDir.'/twigdoc_data.js');

        // 2. Validate JS Data Content
        $jsContent = file_get_contents($this->tempDir.'/twigdoc_data.js');
        $this->assertIsString($jsContent);
        $this->assertStringContainsString('window.TWIGDOC_DATA =', $jsContent);

        // Extract JSON to verify structure
        if (1 !== preg_match('/window\.TWIGDOC_DATA = (.*);/s', $jsContent, $matches)) {
            self::fail('Could not find JSON payload in JS file');
        }

        $data = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);
        /** @var array<int, array{path: string, description: string|null, variables: array<int, array{name: string, type: string, required: bool, description: string|null}>}> $data */
        $data = $data;
        $this->assertCount(2, $data);

        // Check first template (header)
        $header = $data[0];
        $this->assertSame('partials/header.twig', $header['path']);
        $this->assertSame('Header template', $header['description']);
        $this->assertCount(2, $header['variables']);
        $this->assertSame('title', $header['variables'][0]['name']);

        // 3. Validate HTML Content (basic check)
        $htmlContent = file_get_contents($this->tempDir.'/index.html');
        $this->assertIsString($htmlContent);
        $this->assertStringContainsString('<!DOCTYPE html>', $htmlContent);
        $this->assertStringContainsString('src="twigdoc_data.js"', $htmlContent);
        $this->assertStringContainsString('<div id="navTree"', $htmlContent);
    }

    public function testGenerateExposesBlockAndMacroDocumentation(): void
    {
        $definitions = [
            new TemplateDefinition(
                'layout.twig',
                [],
                null,
                ['content' => 'Renders the page body.'],
                ['input' => 'Renders an HTML input.'],
            ),
        ];

        (new HtmlGenerator())->generate($definitions, $this->tempDir);

        $payload = file_get_contents($this->tempDir.'/twigdoc_data.js');
        $this->assertIsString($payload);
        $data = json_decode(rtrim(trim(str_replace('window.TWIGDOC_DATA = ', '', $payload)), ';'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);
        /** @var array<int, array{blocks: array<int, array{name: string, documentation: string}>, macros: array<int, array{name: string, documentation: string}>}> $data */
        $data = $data;

        $this->assertSame(
            [['name' => 'content', 'documentation' => 'Renders the page body.']],
            $data[0]['blocks'],
        );
        $this->assertSame(
            [['name' => 'input', 'documentation' => 'Renders an HTML input.']],
            $data[0]['macros'],
        );

        $htmlContent = file_get_contents($this->tempDir.'/index.html');
        $this->assertIsString($htmlContent);
        $this->assertStringContainsString('renderDocumentationCard', $htmlContent);
    }
}
