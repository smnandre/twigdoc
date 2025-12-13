<?php

declare(strict_types=1);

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
    public function it_shows_documentation_for_template(): void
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
    public function it_warns_when_no_documentation_found(): void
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
    public function it_fails_when_template_not_found(): void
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
    public function it_shows_template_without_description(): void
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
    public function it_shows_template_with_no_variables(): void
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
    public function it_shows_array_types(): void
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
}
