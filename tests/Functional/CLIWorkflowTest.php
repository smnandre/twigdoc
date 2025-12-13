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

namespace TwigDoc\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use TwigDoc\Command\GenerateCommand;
use TwigDoc\Command\ShowCommand;
use TwigDoc\Command\ValidateCommand;

/**
 * Functional tests for CLI workflow - testing the complete command-line usage.
 */
#[CoversClass(GenerateCommand::class)]
#[CoversClass(ShowCommand::class)]
#[CoversClass(ValidateCommand::class)]
final class CLIWorkflowTest extends TestCase
{
    private string $tempDir;
    private string $templatesDir;
    private string $docsDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/twigdoc_cli_'.uniqid();
        $this->templatesDir = $this->tempDir.'/templates';
        $this->docsDir = $this->tempDir.'/docs';
        mkdir($this->templatesDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    #[Test]
    public function itRunsCompleteDocumentationWorkflow(): void
    {
        // Step 1: Create some templates with documentation
        mkdir($this->templatesDir.'/user', 0755, true);
        mkdir($this->templatesDir.'/product', 0755, true);

        file_put_contents(
            $this->templatesDir.'/user/profile.twig',
            <<<'TWIG'
{#
 # @block User profile page
 # @var string $username User's name
 # @var int $age User's age
 # @var ?string $bio Optional biography
 #}
<div class="profile">
    <h1>{{ username }}</h1>
    <p>Age: {{ age }}</p>
    {% if bio %}<p>{{ bio }}</p>{% endif %}
</div>
TWIG
        );

        file_put_contents(
            $this->templatesDir.'/product/detail.twig',
            <<<'TWIG'
{#
 # @block Product detail page
 # @var string $name Product name
 # @var float $price Product price
 # @var bool $inStock Availability status
 #}
<div class="product">
    <h2>{{ name }}</h2>
    <p>${{ price }}</p>
    <p>{{ inStock ? 'In Stock' : 'Out of Stock' }}</p>
</div>
TWIG
        );

        // Step 2: Validate all templates are documented
        $validateCmd = new ValidateCommand();
        $validateTester = new CommandTester($validateCmd);

        $exitCode = $validateTester->execute([
            'templates' => $this->templatesDir,
        ]);

        $this->assertSame(0, $exitCode);
        $output = $validateTester->getDisplay();
        $this->assertStringContainsString('All templates are documented!', $output);

        // Step 3: Show documentation for specific template
        $showCmd = new ShowCommand();
        $showTester = new CommandTester($showCmd);

        $showTester->execute([
            'template' => $this->templatesDir.'/user/profile.twig',
        ]);

        $output = $showTester->getDisplay();
        $this->assertStringContainsString('User profile page', $output);
        $this->assertStringContainsString('$username', $output);
        $this->assertStringContainsString('string', $output);
        $this->assertStringContainsString('$age', $output);
        $this->assertStringContainsString('int', $output);

        // Step 4: Generate markdown documentation
        $generateCmd = new GenerateCommand();
        $generateTester = new CommandTester($generateCmd);

        $exitCode = $generateTester->execute([
            'templates' => $this->templatesDir,
            '--output' => $this->docsDir,
            '--format' => 'markdown',
        ]);

        $this->assertSame(0, $exitCode);

        // Verify generated files
        $this->assertFileExists($this->docsDir.'/index.md');
        $this->assertFileExists($this->docsDir.'/user/profile.md');
        $this->assertFileExists($this->docsDir.'/product/detail.md');

        // Verify content
        $indexContent = file_get_contents($this->docsDir.'/index.md');
        assert(is_string($indexContent));
        $this->assertStringContainsString('Template Documentation', $indexContent);
        $this->assertStringContainsString('user/profile.twig', $indexContent);
        $this->assertStringContainsString('product/detail.twig', $indexContent);

        $profileDoc = file_get_contents($this->docsDir.'/user/profile.md');
        assert(is_string($profileDoc));
        $this->assertStringContainsString('# user/profile.twig', $profileDoc);
        $this->assertStringContainsString('User profile page', $profileDoc);
        $this->assertStringContainsString('`$username`', $profileDoc);
        $this->assertStringContainsString('`string`', $profileDoc);
    }

    #[Test]
    public function itDetectsUndocumentedTemplates(): void
    {
        // Create documented template
        file_put_contents(
            $this->templatesDir.'/documented.twig',
            '{# @var string $name #}<h1>{{ name }}</h1>'
        );

        // Create undocumented template
        file_put_contents(
            $this->templatesDir.'/undocumented.twig',
            '<h1>No docs here</h1>'
        );

        $cmd = new ValidateCommand();
        $tester = new CommandTester($cmd);

        $exitCode = $tester->execute([
            'templates' => $this->templatesDir,
        ]);

        $this->assertSame(1, $exitCode);  // Should fail
        $output = $tester->getDisplay();
        $this->assertStringContainsString('1 template(s) are missing documentation', $output);
        $this->assertStringContainsString('undocumented.twig', $output);
    }

    #[Test]
    public function itHandlesNestedTemplateStructure(): void
    {
        // Create nested template structure
        mkdir($this->templatesDir.'/admin/users', 0755, true);
        mkdir($this->templatesDir.'/public/pages', 0755, true);

        file_put_contents(
            $this->templatesDir.'/admin/users/list.twig',
            '{# @var array $users #}<ul>{% for u in users %}<li>{{ u }}</li>{% endfor %}</ul>'
        );

        file_put_contents(
            $this->templatesDir.'/public/pages/home.twig',
            '{# @var string $title #}<h1>{{ title }}</h1>'
        );

        // Generate docs
        $cmd = new GenerateCommand();
        $tester = new CommandTester($cmd);

        $tester->execute([
            'templates' => $this->templatesDir,
            '--output' => $this->docsDir,
            '--format' => 'markdown',
        ]);

        // Verify nested structure is preserved
        $this->assertFileExists($this->docsDir.'/admin/users/list.md');
        $this->assertFileExists($this->docsDir.'/public/pages/home.md');
    }

    #[Test]
    public function itProvidesUsefulErrorForNonexistentTemplate(): void
    {
        $cmd = new ShowCommand();
        $tester = new CommandTester($cmd);

        $exitCode = $tester->execute([
            'template' => '/nonexistent/template.twig',
        ]);

        $this->assertSame(1, $exitCode);
        $output = $tester->getDisplay();
        $this->assertStringContainsString('Template not found', $output);
    }

    #[Test]
    public function itGeneratesEmptyDocsForTemplatesWithoutAnnotations(): void
    {
        file_put_contents(
            $this->templatesDir.'/plain.twig',
            '<h1>Just HTML</h1>'
        );

        file_put_contents(
            $this->templatesDir.'/documented.twig',
            '{# @var string $x #}<p>{{ x }}</p>'
        );

        $cmd = new GenerateCommand();
        $tester = new CommandTester($cmd);

        $tester->execute([
            'templates' => $this->templatesDir,
            '--output' => $this->docsDir,
            '--format' => 'markdown',
        ]);

        // Only documented template should generate docs
        $this->assertFileExists($this->docsDir.'/documented.md');
        $this->assertFileDoesNotExist($this->docsDir.'/plain.md');

        $output = $tester->getDisplay();
    }

    #[Test]
    public function itShowsTemplateWithOnlyBlockAnnotation(): void
    {
        file_put_contents(
            $this->templatesDir.'/simple.twig',
            '{# @block Simple template #}<h1>Hello</h1>'
        );

        $cmd = new ShowCommand();
        $tester = new CommandTester($cmd);

        $tester->execute([
            'template' => $this->templatesDir.'/simple.twig',
        ]);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Simple template', $output);
        $this->assertStringContainsString('No documented variables', $output);
    }

    #[Test]
    public function itHandlesTemplatesWithComplexTypes(): void
    {
        file_put_contents(
            $this->templatesDir.'/advanced.twig',
            <<<'TWIG'
{#
 # @var App\Entity\User $currentUser
 # @var Product[] $products
 # @var ?Category $category
 # @var string[] $tags
 #}
<div>Template content</div>
TWIG
        );

        $cmd = new ShowCommand();
        $tester = new CommandTester($cmd);

        $tester->execute([
            'template' => $this->templatesDir.'/advanced.twig',
        ]);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('App\Entity\User', $output);
        $this->assertStringContainsString('Product[]', $output);
        $this->assertStringContainsString('Category', $output);
        $this->assertStringContainsString('No', $output);  // Not required (nullable)
        $this->assertStringContainsString('string[]', $output);
    }

    #[Test]
    public function itValidatesAllTemplatesInCiWorkflow(): void
    {
        // Simulate CI workflow: create project with all templates documented
        mkdir($this->templatesDir.'/layout', 0755, true);
        mkdir($this->templatesDir.'/components', 0755, true);

        file_put_contents(
            $this->templatesDir.'/layout/base.twig',
            '{# @var string $title #}<!DOCTYPE html><title>{{ title }}</title>'
        );

        file_put_contents(
            $this->templatesDir.'/components/header.twig',
            '{# @var ?string $logo #}{% if logo %}<img src="{{ logo }}">{% endif %}'
        );

        $cmd = new ValidateCommand();
        $tester = new CommandTester($cmd);

        $exitCode = $tester->execute([
            'templates' => $this->templatesDir,
        ]);

        // Should pass - all templates documented
        $this->assertSame(0, $exitCode);

        // Add undocumented template
        file_put_contents(
            $this->templatesDir.'/error.twig',
            '<h1>Oops!</h1>'
        );

        $exitCode = $tester->execute([
            'templates' => $this->templatesDir,
        ]);

        // Should fail - undocumented template added
        $this->assertSame(1, $exitCode);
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
