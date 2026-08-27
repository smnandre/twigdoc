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

namespace TwigDoc\Tests\Command;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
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
        $this->tempDir = sys_get_temp_dir().'/twigdoc_test_'.uniqid();
        mkdir($this->tempDir);
        mkdir($this->tempDir.'/templates');
        mkdir($this->tempDir.'/docs');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    #[Test]
    public function itGeneratesDocumentationForTemplates(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/user.twig',
            '{# @var string $name User name #}<h1>{{ name }}</h1>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
            '--output' => $this->tempDir.'/docs',
            '--format' => 'markdown',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($this->tempDir.'/docs/user.md');
        $this->assertFileExists($this->tempDir.'/docs/index.md');

        $content = file_get_contents($this->tempDir.'/docs/user.md');
        assert(is_string($content));
        $this->assertStringContainsString('# user.twig', $content);
        $this->assertStringContainsString('`$name`', $content);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Documented 1 template(s)', $output);
    }

    #[Test]
    public function itSkipsTemplatesWithoutDocumentation(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/plain.twig',
            '<h1>No documentation</h1>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
            '--output' => $this->tempDir.'/docs',
            '--format' => 'markdown',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileDoesNotExist($this->tempDir.'/docs/plain.md');
        $this->assertFileExists($this->tempDir.'/docs/index.md');

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Skipped 1 template(s) with no TwigDoc annotations', $output);
    }

    #[Test]
    public function itCanIncludeTemplatesWithoutDocumentationWhenOptionEnabled(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/plain.twig',
            '<h1>No documentation</h1>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
            '--output' => $this->tempDir.'/docs',
            '--format' => 'markdown',
            '--include-empty' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($this->tempDir.'/docs/plain.md');
        $content = file_get_contents($this->tempDir.'/docs/plain.md');
        assert(is_string($content));
        $this->assertStringContainsString('_No documented variables._', $content);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Added placeholder docs for 1 template(s)', $output);
    }

    #[Test]
    public function itGeneratesDocumentationFromFixtureDirectory(): void
    {
        $templatesDir = __DIR__.'/../fixtures/templates';
        $outputDir = $this->tempDir.'/fixture_docs';

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $templatesDir,
            '--output' => $outputDir,
            '--format' => 'markdown',
            '--include-empty' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($outputDir.'/example.md');
        $this->assertFileExists($outputDir.'/user/profile.md');
        $this->assertFileExists($outputDir.'/product/list.md');
        $this->assertFileExists($outputDir.'/blog/post/detail.md');
        $this->assertFileExists($outputDir.'/blog/post/comments/item.md');
        $this->assertFileExists($outputDir.'/admin/dashboard/widgets/stats.md');
        $this->assertFileExists($outputDir.'/partials/notes.md');
        $this->assertFileDoesNotExist($outputDir.'/.hidden/secret.md');
        $this->assertFileDoesNotExist($outputDir.'/.internal.md');

        $index = file_get_contents($outputDir.'/index.md');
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
    public function itBuildsHtmlAssetsFromFixtureDirectory(): void
    {
        $templatesDir = __DIR__.'/../fixtures/templates';
        $outputDir = $this->tempDir.'/fixture_html';

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $templatesDir,
            '--output' => $outputDir,
            '--format' => 'html',
            '--include-empty' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($outputDir.'/index.html');
        $this->assertFileExists($outputDir.'/twigdoc_data.js');

        $payload = file_get_contents($outputDir.'/twigdoc_data.js');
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

        $this->assertTrue(array_is_list($data));
        $this->assertGreaterThan(0, count($data));

        $example = array_values(array_filter(
            $data,
            static fn (array $item): bool => 'example.twig' === $item['path']
        ));
        $this->assertCount(1, $example);
        $this->assertTrue(array_is_list($example[0]['variables']));
        $this->assertGreaterThan(0, count($example[0]['variables']));
        $this->assertSame('username', $example[0]['variables'][0]['name']);

        $detail = array_values(array_filter(
            $data,
            static fn (array $item): bool => 'blog/post/detail.twig' === $item['path']
        ));
        $this->assertCount(1, $detail);
        $this->assertSame('Detailed blog post view', $detail[0]['description']);
        $this->assertCount(4, $detail[0]['variables']);

        $deepNested = array_values(array_filter(
            $data,
            static fn (array $item): bool => 'admin/dashboard/widgets/stats.twig' === $item['path']
        ));
        $this->assertCount(1, $deepNested);
        $this->assertNull($deepNested[0]['description']);
        $this->assertCount(2, $deepNested[0]['variables']);

        $notes = array_values(array_filter(
            $data,
            static fn (array $item): bool => 'partials/notes.twig' === $item['path']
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
    public function itFailsWhenTemplatesDirectoryNotFound(): void
    {
        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => '/nonexistent/directory',
            '--output' => $this->tempDir.'/docs',
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('Templates directory not found', $output);
    }

    #[Test]
    public function itWarnsWhenNoTemplatesFound(): void
    {
        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
            '--output' => $this->tempDir.'/docs',
            '--format' => 'markdown',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('No Twig templates found', $output);
    }

    #[Test]
    public function itFailsForInvalidFormat(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/format.twig',
            '{# @var string $name #}<p>{{ name }}</p>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
            '--output' => $this->tempDir.'/docs',
            '--format' => 'pdf',
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Format must be either "html" or "markdown"', $tester->getDisplay());
    }

    #[Test]
    public function itEmitsVerboseMessagesForDocumentedAndPlaceholderTemplates(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/documented.twig',
            '{# @var string $name #}<p>{{ name }}</p>'
        );
        file_put_contents($this->tempDir.'/templates/placeholder.twig', '<p>No docs</p>');

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $tester->execute(
            [
                'templates' => $this->tempDir.'/templates',
                '--output' => $this->tempDir.'/docs',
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
    public function itEmitsVerboseMessageForSkippedTemplates(): void
    {
        file_put_contents($this->tempDir.'/templates/skipped.twig', '<p>No docs</p>');

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $tester->execute(
            [
                'templates' => $this->tempDir.'/templates',
                '--output' => $this->tempDir.'/docs',
                '--format' => 'markdown',
            ],
            ['verbosity' => OutputInterface::VERBOSITY_VERY_VERBOSE]
        );

        $this->assertStringContainsString('Skipped (no annotations): skipped.twig', $tester->getDisplay());
    }

    #[Test]
    public function itHandlesUnreadableTemplatesGracefully(): void
    {
        $unreadable = $this->tempDir.'/templates/unreadable.twig';
        file_put_contents($unreadable, '{# @var string $name #}<p>{{ name }}</p>');
        chmod($unreadable, 0o200); // write-only, so reading fails

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        set_error_handler(static fn (int $errno, string $errstr): bool => true);
        try {
            $exitCode = $tester->execute(
                [
                    'templates' => $this->tempDir.'/templates',
                    '--output' => $this->tempDir.'/docs',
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
    public function itCreatesOutputDirectoryIfNotExists(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/test.twig',
            '{# @var string $x #}<p>{{ x }}</p>'
        );

        $outputDir = $this->tempDir.'/new_docs';
        $this->assertDirectoryDoesNotExist($outputDir);

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $tester->execute([
            'templates' => $this->tempDir.'/templates',
            '--output' => $outputDir,
            '--format' => 'markdown',
        ]);

        $this->assertDirectoryExists($outputDir);
        $this->assertFileExists($outputDir.'/test.md');
    }

    #[Test]
    public function itHandlesNestedTemplateDirectories(): void
    {
        mkdir($this->tempDir.'/templates/user');
        file_put_contents(
            $this->tempDir.'/templates/user/profile.twig',
            '{# @var string $name #}<h1>{{ name }}</h1>'
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $tester->execute([
            'templates' => $this->tempDir.'/templates',
            '--output' => $this->tempDir.'/docs',
            '--format' => 'markdown',
        ]);

        $this->assertDirectoryExists($this->tempDir.'/docs/user');
        $this->assertFileExists($this->tempDir.'/docs/user/profile.md');
    }

    #[Test]
    public function itUsesDefaultPathsWhenNotSpecified(): void
    {
        // The default paths resolve against the current directory, which this repository also
        // fills with a templates and a docs directory. Run from a scratch one instead.
        $previousCwd = getcwd();
        $this->assertIsString($previousCwd);
        chdir($this->tempDir);

        try {
            file_put_contents(
                $this->tempDir.'/templates/default.twig',
                '{# @var string $test #}<p>{{ test }}</p>'
            );

            $command = new GenerateCommand();
            $tester = new CommandTester($command);

            $exitCode = $tester->execute([]);

            $this->assertSame(Command::SUCCESS, $exitCode);
            $this->assertFileExists($this->tempDir.'/docs/index.html');
        } finally {
            chdir($previousCwd);
        }
    }

    #[Test]
    public function itGeneratesDocumentationFromNativeDocumentationComments(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/layout.twig',
            <<<'TWIG'
                {% types {
                    ## The page title.
                    title: 'string',
                } %}
                {## Renders the page body. ##}
                {% block content %}{% endblock %}
                TWIG
        );

        $command = new GenerateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
            '--output' => $this->tempDir.'/docs',
            '--format' => 'markdown',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Documented 1 template(s)', $tester->getDisplay());

        $markdown = file_get_contents($this->tempDir.'/docs/layout.md');
        $this->assertIsString($markdown);
        $this->assertStringContainsString('| `$title` | `string` | Yes | The page title. |', $markdown);
        $this->assertStringContainsString('## Blocks', $markdown);
        $this->assertStringContainsString('| `content` | Renders the page body. |', $markdown);
    }

    #[Test]
    public function itFindsTemplatesAndSkipsHiddenEntries(): void
    {
        $command = new GenerateCommand();
        $ref = new \ReflectionClass($command);
        $method = $ref->getMethod('findTemplates');

        $result = $method->invoke($command, __DIR__.'/../fixtures/templates');
        $this->assertIsArray($result);
        $this->assertContainsOnlyString($result);
        /** @var array<int, string> $result */
        $result = $result;

        $expected = realpath(__DIR__.'/../fixtures/templates/example.twig');
        $normalized = array_map(
            static fn (string $path): string => realpath($path) ?: $path,
            $result
        );
        $this->assertContains($expected, $normalized);

        foreach ($result as $path) {
            $this->assertStringNotContainsString('/.hidden/', $path);
            $this->assertStringNotContainsString('.internal.twig', $path);
        }
    }

    #[Test]
    public function itSkipsBrokenSymlinksWhenFindingTemplates(): void
    {
        if (!function_exists('symlink')) {
            $this->markTestSkipped('Symlinks not supported on this platform.');
        }

        $dir = $this->tempDir.'/link_templates';
        mkdir($dir);
        file_put_contents($dir.'/valid.twig', '{# @var string $x #}<p>{{ x }}</p>');
        $brokenLink = $dir.'/broken.twig';
        @unlink($brokenLink);
        if (false === @symlink($dir.'/missing.twig', $brokenLink)) {
            $this->markTestSkipped('Unable to create symlink.');
        }

        $command = new GenerateCommand();
        $ref = new \ReflectionClass($command);
        $method = $ref->getMethod('findTemplates');

        /** @var array<int, string> $result */
        $result = $method->invoke($command, $dir);

        $this->assertContains($dir.'/valid.twig', $result);
        $this->assertNotContains($brokenLink, $result);
    }

    #[Test]
    public function itIgnoresEmptySegmentsWhenCheckingHiddenPaths(): void
    {
        $command = new GenerateCommand();
        $ref = new \ReflectionClass($command);
        $method = $ref->getMethod('containsHiddenSegment');

        $this->assertFalse($method->invoke($command, 'dir//file.twig'));
        $this->assertTrue($method->invoke($command, 'dir/.hidden/file.twig'));
    }

    #[Test]
    public function itCanGenerateMarkdownDirectly(): void
    {
        $outputDir = $this->tempDir.'/markdown_unit';
        mkdir($outputDir, 0755, true);

        $definitions = [
            new TemplateDefinition('nested/example.twig', [
                'title' => new Variable('title', 'string', true, 'Page title'),
            ], 'Example template'),
        ];

        $command = new GenerateCommand();
        $ref = new \ReflectionClass($command);
        $method = $ref->getMethod('generateMarkdown');

        $io = new SymfonyStyle(new ArrayInput([]), new BufferedOutput());
        $method->invoke($command, $definitions, $outputDir, $io);

        $this->assertFileExists($outputDir.'/nested/example.md');
        $markdown = file_get_contents($outputDir.'/nested/example.md');
        $this->assertIsString($markdown);
        $this->assertStringContainsString('# nested/example.twig', $markdown);
        $this->assertStringContainsString('Page title', $markdown);
        $this->assertFileExists($outputDir.'/index.md');
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir.'/'.$file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
