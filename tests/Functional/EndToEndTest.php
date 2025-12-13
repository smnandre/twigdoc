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
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use TwigDoc\TwigDoc;

/**
 * End-to-end functional tests that verify the entire TwigDoc workflow.
 */
#[CoversClass(TwigDoc::class)]
final class EndToEndTest extends TestCase
{
    private string $tempDir;
    private string $templatesDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/twigdoc_functional_'.uniqid();
        $this->templatesDir = $this->tempDir.'/templates';
        mkdir($this->templatesDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    #[Test]
    public function itParsesAndValidatesProgrammatically(): void
    {
        file_put_contents(
            $this->templatesDir.'/api.twig',
            <<<'TWIG'
{#
 # @block API response template
 # @var int $status HTTP status code
 # @var string $message Response message
 # @var array $data Response data
 #}
{
    "status": {{ status }},
    "message": "{{ message }}",
    "data": {{ data|json_encode }}
}
TWIG
        );

        // Parse the template
        $definition = TwigDoc::parse($this->templatesDir.'/api.twig');

        $this->assertNotNull($definition);
        $this->assertSame('API response template', $definition->description);
        $this->assertCount(3, $definition->variables);
        $this->assertArrayHasKey('status', $definition->variables);
        $this->assertArrayHasKey('message', $definition->variables);
        $this->assertArrayHasKey('data', $definition->variables);

        // Validate with correct data
        TwigDoc::validate($this->templatesDir.'/api.twig', [
            'status' => 200,
            'message' => 'Success',
            'data' => ['key' => 'value'],
        ]);

        // Should throw exception for wrong type
        $this->expectException(\RuntimeException::class);
        TwigDoc::validate($this->templatesDir.'/api.twig', [
            'status' => 'two hundred',  // Wrong type
            'message' => 'Success',
            'data' => [],
        ]);
    }

    #[Test]
    public function itGeneratesAndValidatesDocumentationWorkflow(): void
    {
        // Create multiple documented templates
        file_put_contents(
            $this->templatesDir.'/product.twig',
            <<<'TWIG'
{#
 # @block Product detail page
 # @var string $name Product name
 # @var float $price Product price
 #}
<h1>{{ name }}</h1>
<p>Price: ${{ price }}</p>
TWIG
        );

        file_put_contents(
            $this->templatesDir.'/category.twig',
            <<<'TWIG'
{#
 # @block Category listing
 # @var string $title Category title
 # @var array $products List of products
 #}
<h1>{{ title }}</h1>
<p>{{ products|length }} products</p>
TWIG
        );

        // Parse all templates
        $productDef = TwigDoc::parse($this->templatesDir.'/product.twig');
        $categoryDef = TwigDoc::parse($this->templatesDir.'/category.twig');

        $this->assertNotNull($productDef);
        $this->assertNotNull($categoryDef);
        $this->assertSame('Product detail page', $productDef->description);
        $this->assertSame('Category listing', $categoryDef->description);

        // Validate against correct data
        TwigDoc::validate($this->templatesDir.'/product.twig', [
            'name' => 'Widget',
            'price' => 29.99,
        ]);

        TwigDoc::validate($this->templatesDir.'/category.twig', [
            'title' => 'Electronics',
            'products' => [],
        ]);

        // Render templates with Twig
        $loader = new FilesystemLoader($this->templatesDir);
        $twig = new Environment($loader);

        $output1 = $twig->render('product.twig', [
            'name' => 'Widget',
            'price' => 29.99,
        ]);

        $output2 = $twig->render('category.twig', [
            'title' => 'Electronics',
            'products' => [],
        ]);

        $this->assertStringContainsString('Widget', $output1);
        $this->assertStringContainsString('Electronics', $output2);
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
