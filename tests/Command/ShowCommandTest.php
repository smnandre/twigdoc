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
use TwigDoc\Command\ShowCommand;

#[CoversClass(ShowCommand::class)]
final class ShowCommandTest extends TestCase
{
    #[Test]
    public function itShowsDocumentationForTemplate(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'twig');
        file_put_contents(
            $tempFile,
            <<<'TWIG'
{#
 # @block User profile page
 # @var string $username User's display name
 # @var int $age User's age
 # @var ?string $email Optional email
 #}
<h1>{{ username }}</h1>
TWIG
        );

        $command = new ShowCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'template' => $tempFile,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString($tempFile, $output);
        $this->assertStringContainsString('User profile page', $output);
        $this->assertStringContainsString('$username', $output);
        $this->assertStringContainsString('string', $output);
        $this->assertStringContainsString('Yes', $output);
        $this->assertStringContainsString("User's display name", $output);
        $this->assertStringContainsString('$age', $output);
        $this->assertStringContainsString('int', $output);
        $this->assertStringContainsString('$email', $output);
        $this->assertStringContainsString('No', $output);

        unlink($tempFile);
    }

    #[Test]
    public function itWarnsWhenNoDocumentationFound(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'twig');
        file_put_contents($tempFile, '<h1>No documentation</h1>');

        $command = new ShowCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'template' => $tempFile,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('No documentation found in template', $output);

        unlink($tempFile);
    }

    #[Test]
    public function itFailsWhenTemplateNotFound(): void
    {
        $command = new ShowCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'template' => '/nonexistent/template.twig',
        ]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('Template not found', $output);
    }

    #[Test]
    public function itShowsTemplateWithoutDescription(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'twig');
        file_put_contents(
            $tempFile,
            '{# @var string $name #}<h1>{{ name }}</h1>'
        );

        $command = new ShowCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'template' => $tempFile,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('$name', $output);
        $this->assertStringContainsString('string', $output);

        unlink($tempFile);
    }

    #[Test]
    public function itShowsTemplateWithNoVariables(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'twig');
        file_put_contents(
            $tempFile,
            '{# @block Simple template #}<h1>Hello</h1>'
        );

        $command = new ShowCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'template' => $tempFile,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('Simple template', $output);
        $this->assertStringContainsString('No documented variables', $output);

        unlink($tempFile);
    }

    #[Test]
    public function itShowsArrayTypes(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'twig');
        file_put_contents(
            $tempFile,
            '{# @var Product[] $products List of products #}<ul>{% for p in products %}<li>{{ p }}</li>{% endfor %}</ul>'
        );

        $command = new ShowCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'template' => $tempFile,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('$products', $output);
        $this->assertStringContainsString('Product[]', $output);
        $this->assertStringContainsString('List of products', $output);

        unlink($tempFile);
    }

    #[Test]
    public function itShowsNativeDocumentationComments(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'twig');
        file_put_contents(
            $tempFile,
            <<<'TWIG'
{% types {
    ## The number of unread messages.
    unread_count: 'number',
} %}
{## Renders the page body. ##}
{% block content %}{% endblock %}

{## Renders an HTML input. ##}
{% macro input(name) %}{% endmacro %}
TWIG
        );

        $command = new ShowCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            'template' => $tempFile,
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('$unread_count', $output);
        $this->assertStringContainsString('number', $output);
        $this->assertStringContainsString('The number of unread messages.', $output);
        $this->assertStringContainsString('content', $output);
        $this->assertStringContainsString('Renders the page body.', $output);
        $this->assertStringContainsString('input', $output);
        $this->assertStringContainsString('Renders an HTML input.', $output);

        unlink($tempFile);
    }
}
