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
use Symfony\Component\Console\Tester\CommandTester;
use TwigDoc\Command\ValidateCommand;

#[CoversClass(ValidateCommand::class)]
final class ValidateCommandTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/twigdoc_validate_test_'.uniqid();
        mkdir($this->tempDir);
        mkdir($this->tempDir.'/templates');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    #[Test]
    public function itSucceedsWhenAllTemplatesAreDocumented(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/user.twig',
            '{# @var string $name #}<h1>{{ name }}</h1>'
        );
        file_put_contents(
            $this->tempDir.'/templates/product.twig',
            '{# @var int $id #}<p>{{ id }}</p>'
        );

        $command = new ValidateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('All templates are documented!', $output);
        $this->assertStringContainsString('Validating 2 template(s)', $output);
    }

    #[Test]
    public function itFailsWhenTemplatesAreUndocumented(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/documented.twig',
            '{# @var string $name #}<h1>{{ name }}</h1>'
        );
        file_put_contents(
            $this->tempDir.'/templates/undocumented.twig',
            '<h1>No docs</h1>'
        );
        file_put_contents(
            $this->tempDir.'/templates/another_undocumented.twig',
            '<p>Also no docs</p>'
        );

        $command = new ValidateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('2 template(s) are missing documentation', $output);
        $this->assertStringContainsString('undocumented.twig', $output);
        $this->assertStringContainsString('another_undocumented.twig', $output);
    }

    #[Test]
    public function itFailsWhenTemplatesDirectoryNotFound(): void
    {
        $command = new ValidateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => '/nonexistent/directory',
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('Templates directory not found', $output);
    }

    #[Test]
    public function itWarnsWhenNoTemplatesFound(): void
    {
        $command = new ValidateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('No Twig templates found', $output);
    }

    #[Test]
    public function itHandlesNestedTemplateDirectories(): void
    {
        mkdir($this->tempDir.'/templates/admin');
        mkdir($this->tempDir.'/templates/user');

        file_put_contents(
            $this->tempDir.'/templates/admin/dashboard.twig',
            '{# @var string $title #}<h1>{{ title }}</h1>'
        );
        file_put_contents(
            $this->tempDir.'/templates/user/profile.twig',
            '<h1>No docs</h1>'
        );

        $command = new ValidateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('1 template(s) are missing documentation', $output);
        $this->assertStringContainsString('user/profile.twig', $output);
    }

    #[Test]
    public function itUsesDefaultTemplatesPath(): void
    {
        // The default path resolves against the current directory. Run from a scratch one so the
        // command never reads, or writes to, the directory the suite was started in.
        $previousCwd = getcwd();
        $this->assertIsString($previousCwd);
        chdir($this->tempDir);

        try {
            file_put_contents(
                $this->tempDir.'/templates/test.twig',
                '{# @var string $x #}<p>{{ x }}</p>'
            );

            $command = new ValidateCommand();
            $tester = new CommandTester($command);

            $exitCode = $tester->execute([]);

            $this->assertSame(Command::SUCCESS, $exitCode);
            $this->assertStringContainsString('Validating 1 template(s)', $tester->getDisplay());
        } finally {
            chdir($previousCwd);
        }
    }

    #[Test]
    public function itCountsTemplatesDocumentedOnlyWithNativeCommentsAsDocumented(): void
    {
        file_put_contents(
            $this->tempDir.'/templates/types.twig',
            "{% types {\n    ## The page title.\n    title: 'string',\n} %}<h1>{{ title }}</h1>"
        );
        file_put_contents(
            $this->tempDir.'/templates/layout.twig',
            "{## Renders the page body. ##}\n{% block content %}{% endblock %}"
        );

        $command = new ValidateCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'templates' => $this->tempDir.'/templates',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('All templates are documented!', $tester->getDisplay());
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
