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

namespace TwigDoc\Tests\Parser;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TwigDoc\Parser\NativeDocParser;

#[CoversClass(NativeDocParser::class)]
final class NativeDocParserTest extends TestCase
{
    private NativeDocParser $parser;

    protected function setUp(): void
    {
        $this->parser = new NativeDocParser();
    }

    public function testItReadsTypeDeclarationsWithInlineDocumentation(): void
    {
        $result = $this->parser->parse($this->fixture('types.twig'), 'types.twig');

        $this->assertSame([
            'is_correct' => [
                'type' => 'boolean',
                'required' => true,
                'description' => 'Whether the answer is correct.',
            ],
            'score' => [
                'type' => 'number',
                'required' => false,
                'description' => 'The number of points awarded for the answer.',
            ],
        ], $result['variables']);
    }

    public function testItReadsDocumentationAttachedToABlock(): void
    {
        $result = $this->parser->parse($this->fixture('blocks.twig'), 'blocks.twig');

        $this->assertSame(['content' => 'Renders the page body.'], $result['blocks']);
    }

    public function testItReadsDocumentationAttachedToAMacro(): void
    {
        $result = $this->parser->parse($this->fixture('blocks.twig'), 'blocks.twig');

        $this->assertSame(['input' => 'Renders an HTML input.'], $result['macros']);
    }

    public function testItMergesConsecutiveDocumentationComments(): void
    {
        $result = $this->parser->parse($this->fixture('consecutive.twig'), 'consecutive.twig');

        $this->assertSame([
            'content' => "Displays the main content.\nThe layout renders this block between the header and footer.",
        ], $result['blocks']);
    }

    public function testItReadsDocumentationAttachedToAnOutputExpression(): void
    {
        $result = $this->parser->parse($this->fixture('mixed.twig'), 'mixed.twig');

        $this->assertSame(
            ['type' => null, 'required' => null, 'description' => 'The name shown in the page heading.'],
            $result['variables']['username'] ?? null,
        );
    }

    public function testItReturnsNothingForATemplateItCannotParse(): void
    {
        $result = $this->parser->parse($this->fixture('invalid.twig'), 'invalid.twig');

        $this->assertSame(['variables' => [], 'blocks' => [], 'macros' => []], $result);
    }

    private function fixture(string $name): string
    {
        $source = file_get_contents(__DIR__.'/../fixtures/native/'.$name);
        $this->assertIsString($source);

        return $source;
    }
}
