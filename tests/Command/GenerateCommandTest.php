<?php

declare(strict_types=1);

namespace TwigDoc\Tests\Command;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Tester\CommandTester;
use TwigDoc\Command\GenerateCommand;
use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Parser\Variable;

#[CoversClass(GenerateCommand::class)]
final class GenerateCommandTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/twigdoc_test_' . uniqid();
        mkdir($this->tempDir);
        mkdir($this->tempDir . '/templates');
        mkdir($this->tempDir . '/docs');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    #[Test]
    public function it_generates_documentation_for_templates(): void
    {
        file_put_contents(
            $this->tempDir . '/templates/user.twig',
            '{# @var string $name User name #}<h1>{{ name }}</h1>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir . '/templates',
            '--output' => $this->tempDir . '/docs',
            '--format' => 'markdown',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($this->tempDir . '/docs/user.md');
        $this->assertFileExists($this->tempDir . '/docs/index.md');

        $content = file_get_contents($this->tempDir . '/docs/user.md');
        assert(is_string($content));
        $this->assertStringContainsString('# user.twig', $content);
        $this->assertStringContainsString('`$name`', $content);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Documented 1 template(s)', $output);
    }

    #[Test]
    public function it_skips_templates_without_documentation(): void
    {
        file_put_contents(
            $this->tempDir . '/templates/plain.twig',
            '<h1>No documentation</h1>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir . '/templates',
            '--output' => $this->tempDir . '/docs',
            '--format' => 'markdown',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileDoesNotExist($this->tempDir . '/docs/plain.md');
        $this->assertFileExists($this->tempDir . '/docs/index.md');

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Skipped 1 template(s) with no TwigDoc annotations', $output);
    }

    #[Test]
    public function it_can_include_templates_without_documentation_when_option_enabled(): void
    {
        file_put_contents(
            $this->tempDir . '/templates/plain.twig',
            '<h1>No documentation</h1>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir . '/templates',
            '--output' => $this->tempDir . '/docs',
            '--format' => 'markdown',
            '--include-empty' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($this->tempDir . '/docs/plain.md');
        $content = file_get_contents($this->tempDir . '/docs/plain.md');
        assert(is_string($content));
        $this->assertStringContainsString('_No documented variables._', $content);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Added placeholder docs for 1 template(s)', $output);
    }

    #[Test]
    public function it_generates_documentation_from_fixture_directory(): void
    {
        $templatesDir = __DIR__ . '/../fixtures/templates';
        $outputDir = $this->tempDir . '/fixture_docs';

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $templatesDir,
            '--output' => $outputDir,
            '--format' => 'markdown',
            '--include-empty' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($outputDir . '/example.md');
        $this->assertFileExists($outputDir . '/user/profile.md');
        $this->assertFileExists($outputDir . '/product/list.md');
        $this->assertFileExists($outputDir . '/blog/post/detail.md');
        $this->assertFileExists($outputDir . '/blog/post/comments/item.md');
        $this->assertFileExists($outputDir . '/admin/dashboard/widgets/stats.md');
        $this->assertFileExists($outputDir . '/partials/notes.md');
        $this->assertFileDoesNotExist($outputDir . '/.hidden/secret.md');
        $this->assertFileDoesNotExist($outputDir . '/.internal.md');

        $index = file_get_contents($outputDir . '/index.md');
        assert(is_string($index));
        $this->assertStringContainsString('example.twig', $index);
        $this->assertStringContainsString('user/profile.twig', $index);
        $this->assertStringContainsString('blog/post/detail.twig', $index);
        $this->assertStringContainsString('blog/post/comments/item.twig', $index);
        $this->assertStringContainsString('admin/dashboard/widgets/stats.twig', $index);
        $this->assertStringContainsString('partials/notes.twig', $index);
        $this->assertStringNotContainsString('.hidden/secret.twig', $index);
        $this->assertStringNotContainsString('.internal.twig', $index);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Documented 6 template(s)', $output);
        $this->assertStringContainsString('Added placeholder docs for 1 template(s)', $output);
    }

    #[Test]
    public function it_builds_html_assets_from_fixture_directory(): void
    {
        $templatesDir = __DIR__ . '/../fixtures/templates';
        $outputDir = $this->tempDir . '/fixture_html';

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $templatesDir,
            '--output' => $outputDir,
            '--format' => 'html',
            '--include-empty' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($outputDir . '/index.html');
        $this->assertFileExists($outputDir . '/twigdoc_data.js');

        $payload = file_get_contents($outputDir . '/twigdoc_data.js');
        $this->assertIsString($payload);
        $payload = trim($payload);
        $payload = preg_replace('/^window\.TWIGDOC_DATA = /', '', $payload);
        assert(is_string($payload));
        $payload = rtrim($payload, ';');
        $data = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);
        /** @var array<int, array{path: string, description: string|null, variables: array<int, array{name: string, type: string, required: bool, description: string|null}>}> $data */
        $data = $data;
        $this->assertGreaterThan(0, count($data));

        $first = $data[0];
        $this->assertTrue(array_is_list($first['variables']));
        $this->assertGreaterThan(0, count($first['variables']));
        $this->assertSame('username', $first['variables'][0]['name']);

        $detail = array_values(array_filter(
            $data,
            static fn(array $item): bool => $item['path'] === 'blog/post/detail.twig'
        ));
        $this->assertCount(1, $detail);
        $this->assertSame('Detailed blog post view', $detail[0]['description']);
        $this->assertCount(4, $detail[0]['variables']);

        $deepNested = array_values(array_filter(
            $data,
            static fn(array $item): bool => $item['path'] === 'admin/dashboard/widgets/stats.twig'
        ));
        $this->assertCount(1, $deepNested);
        $this->assertNull($deepNested[0]['description']);
        $this->assertCount(2, $deepNested[0]['variables']);

        $notes = array_values(array_filter(
            $data,
            static fn(array $item): bool => $item['path'] === 'partials/notes.twig'
        ));
        $this->assertCount(1, $notes);
        $this->assertCount(0, $notes[0]['variables']);

        $paths = array_column($data, 'path');
        $this->assertNotContains('.hidden/secret.twig', $paths);
        $this->assertNotContains('.internal.twig', $paths);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Documented 6 template(s)', $output);
        $this->assertStringContainsString('Added placeholder docs for 1 template(s)', $output);
    }

    #[Test]
    public function it_fails_when_templates_directory_not_found(): void
    {
        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => '/nonexistent/directory',
            '--output' => $this->tempDir . '/docs',
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('Templates directory not found', $output);
    }

    #[Test]
    public function it_warns_when_no_templates_found(): void
    {
        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir . '/templates',
            '--output' => $this->tempDir . '/docs',
            '--format' => 'markdown',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('No Twig templates found', $output);
    }

    #[Test]
    public function it_fails_for_invalid_format(): void
    {
        file_put_contents(
            $this->tempDir . '/templates/format.twig',
            '{# @var string $name #}<p>{{ name }}</p>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir . '/templates',
            '--output' => $this->tempDir . '/docs',
            '--format' => 'pdf',
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Format must be either "html" or "markdown"', $tester->getDisplay());
    }

    #[Test]
    public function it_emits_verbose_messages_for_documented_and_placeholder_templates(): void
    {
        file_put_contents(
            $this->tempDir . '/templates/documented.twig',
            '{# @var string $name #}<p>{{ name }}</p>'
        );
        file_put_contents($this->tempDir . '/templates/placeholder.twig', '<p>No docs</p>');

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $tester->execute(
            [
                'templates' => $this->tempDir . '/templates',
                '--output' => $this->tempDir . '/docs',
                '--format' => 'markdown',
                '--include-empty' => true,
            ],
            ['verbosity' => OutputInterface::VERBOSITY_VERY_VERBOSE]
        );

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Documented: documented.twig', $output);
        $this->assertStringContainsString('Placeholder added: placeholder.twig', $output);
    }

    #[Test]
    public function it_emits_verbose_message_for_skipped_templates(): void
    {
        file_put_contents($this->tempDir . '/templates/skipped.twig', '<p>No docs</p>');

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $tester->execute(
            [
                'templates' => $this->tempDir . '/templates',
                '--output' => $this->tempDir . '/docs',
                '--format' => 'markdown',
            ],
            ['verbosity' => OutputInterface::VERBOSITY_VERY_VERBOSE]
        );

        $this->assertStringContainsString('Skipped (no annotations): skipped.twig', $tester->getDisplay());
    }

    #[Test]
    public function it_handles_unreadable_templates_gracefully(): void
    {
        $unreadable = $this->tempDir . '/templates/unreadable.twig';
        file_put_contents($unreadable, '{# @var string $name #}<p>{{ name }}</p>');
        chmod($unreadable, 0o200); // write-only, so reading fails

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        set_error_handler(static fn(int $errno, string $errstr): bool => true);
        try {
            $exitCode = $tester->execute(
                [
                    'templates' => $this->tempDir . '/templates',
                    '--output' => $this->tempDir . '/docs',
                    '--format' => 'markdown',
                ],
                ['verbosity' => OutputInterface::VERBOSITY_VERY_VERBOSE]
            );
        } finally {
            chmod($unreadable, 0o644);
            restore_error_handler();
        }

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('Unable to read template', $output);
    }

    #[Test]
    public function it_creates_output_directory_if_not_exists(): void
    {
        file_put_contents(
            $this->tempDir . '/templates/test.twig',
            '{# @var string $x #}<p>{{ x }}</p>'
        );

        $outputDir = $this->tempDir . '/new_docs';
        $this->assertDirectoryDoesNotExist($outputDir);

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $tester->execute([
            'templates' => $this->tempDir . '/templates',
            '--output' => $outputDir,
            '--format' => 'markdown',
        ]);

        $this->assertDirectoryExists($outputDir);
        $this->assertFileExists($outputDir . '/test.md');
    }

    #[Test]
    public function it_handles_nested_template_directories(): void
    {
        mkdir($this->tempDir . '/templates/user');
        file_put_contents(
            $this->tempDir . '/templates/user/profile.twig',
            '{# @var string $name #}<h1>{{ name }}</h1>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $tester->execute([
            'templates' => $this->tempDir . '/templates',
            '--output' => $this->tempDir . '/docs',
            '--format' => 'markdown',
        ]);

        $this->assertDirectoryExists($this->tempDir . '/docs/user');
        $this->assertFileExists($this->tempDir . '/docs/user/profile.md');
    }

    #[Test]
    public function it_uses_default_paths_when_not_specified(): void
    {
        // Create templates directory with default name
        $defaultTemplatesDir = getcwd() . '/templates';
        if (!is_dir($defaultTemplatesDir)) {
            mkdir($defaultTemplatesDir);
        }

        file_put_contents(
            $defaultTemplatesDir . '/default.twig',
            '{# @var string $test #}<p>{{ test }}</p>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $exitCode);

        // Cleanup
        if (file_exists($defaultTemplatesDir . '/default.twig')) {
            unlink($defaultTemplatesDir . '/default.twig');
        }
        if (is_dir(getcwd() . '/docs')) {
            $this->removeDirectory(getcwd() . '/docs');
        }
        if (is_dir($defaultTemplatesDir) && count(scandir($defaultTemplatesDir)) === 2) {
            rmdir($defaultTemplatesDir);
        }
    }

    #[Test]
    public function it_finds_templates_and_skips_hidden_entries(): void
    {
        $command = new GenerateCommand();
        $ref = new ReflectionClass($command);
        $method = $ref->getMethod('findTemplates');
        $method->setAccessible(true);

        $result = $method->invoke($command, __DIR__ . '/../fixtures/templates');
        $this->assertIsArray($result);
        $this->assertContainsOnly('string', $result);
        /** @var array<int, string> $result */
        $result = $result;

        $expected = realpath(__DIR__ . '/../fixtures/templates/example.twig');
        $normalized = array_map(
            static fn(string $path): string => realpath($path) ?: $path,
            $result
        );
        $this->assertContains($expected, $normalized);

        foreach ($result as $path) {
            $this->assertStringNotContainsString('/.hidden/', $path);
            $this->assertStringNotContainsString('.internal.twig', $path);
        }
    }

    #[Test]
    public function it_skips_broken_symlinks_when_finding_templates(): void
    {
        if (!function_exists('symlink')) {
            $this->markTestSkipped('Symlinks not supported on this platform.');
        }

        $dir = $this->tempDir . '/link_templates';
        mkdir($dir);
        file_put_contents($dir . '/valid.twig', '{# @var string $x #}<p>{{ x }}</p>');
        $brokenLink = $dir . '/broken.twig';
        @unlink($brokenLink);
        if (@symlink($dir . '/missing.twig', $brokenLink) === false) {
            $this->markTestSkipped('Unable to create symlink.');
        }

        $command = new GenerateCommand();
        $ref = new ReflectionClass($command);
        $method = $ref->getMethod('findTemplates');
        $method->setAccessible(true);

        /** @var array<int, string> $result */
        $result = $method->invoke($command, $dir);

        $this->assertContains($dir . '/valid.twig', $result);
        $this->assertNotContains($brokenLink, $result);
    }

    #[Test]
    public function it_ignores_empty_segments_when_checking_hidden_paths(): void
    {
        $command = new GenerateCommand();
        $ref = new ReflectionClass($command);
        $method = $ref->getMethod('containsHiddenSegment');
        $method->setAccessible(true);

        $this->assertFalse($method->invoke($command, 'dir//file.twig'));
        $this->assertTrue($method->invoke($command, 'dir/.hidden/file.twig'));
    }

    #[Test]
    public function it_can_generate_markdown_directly(): void
    {
        $outputDir = $this->tempDir . '/markdown_unit';
        mkdir($outputDir, 0755, true);

        $definitions = [
            new TemplateDefinition('nested/example.twig', [
                'title' => new Variable('title', 'string', true, 'Page title'),
            ], 'Example template'),
        ];

        $command = new GenerateCommand();
        $ref = new ReflectionClass($command);
        $method = $ref->getMethod('generateMarkdown');
        $method->setAccessible(true);

        $io = new SymfonyStyle(new ArrayInput([]), new BufferedOutput());
        $method->invoke($command, $definitions, $outputDir, $io);

        $this->assertFileExists($outputDir . '/nested/example.md');
        $markdown = file_get_contents($outputDir . '/nested/example.md');
        $this->assertIsString($markdown);
        $this->assertStringContainsString('# nested/example.twig', $markdown);
        $this->assertStringContainsString('Page title', $markdown);
        $this->assertFileExists($outputDir . '/index.md');
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
