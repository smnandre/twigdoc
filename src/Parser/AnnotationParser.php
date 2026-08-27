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

namespace TwigDoc\Parser;

final class AnnotationParser
{
    private const VAR_PATTERN = '/@var\s+(\S+)\s+\$(\w+)(?:[ \t]+(.*))?/';
    private const BLOCK_PATTERN = '/@block[ \t]+(.*)/';

    private readonly NativeDocParser $nativeParser;

    public function __construct()
    {
        $this->nativeParser = new NativeDocParser();
    }

    public function parse(string $source, string $path = ''): ?TemplateDefinition
    {
        $variables = [];
        $description = null;

        // Extract all Twig comments {# ... #}
        if (preg_match_all('/\{#(.*?)#\}/s', $source, $matches)) {
            foreach ($matches[1] as $commentContent) {
                // Parse @var annotations
                if (preg_match_all(self::VAR_PATTERN, $commentContent, $varMatches, PREG_SET_ORDER)) {
                    foreach ($varMatches as $match) {
                        $type = $match[1];
                        $name = $match[2];
                        $desc = isset($match[3]) ? trim($match[3]) : null;

                        // Check if type is nullable (starts with ?)
                        $required = true;
                        if (str_starts_with($type, '?')) {
                            $required = false;
                            $type = substr($type, 1);
                        }

                        $variables[$name] = new Variable($name, $type, $required, $desc);
                    }
                }

                // Parse @block annotation for description
                if (preg_match(self::BLOCK_PATTERN, $commentContent, $blockMatch)) {
                    $description = trim($blockMatch[1]);
                }
            }
        }

        $native = $this->nativeParser->parse($source, $path);
        $variables = $this->mergeVariables($variables, $native['variables']);

        if (empty($variables) && null === $description && empty($native['blocks']) && empty($native['macros'])) {
            return null;
        }

        return new TemplateDefinition($path, $variables, $description, $native['blocks'], $native['macros']);
    }

    /**
     * Native documentation wins field by field, annotations fill in what it does not carry.
     *
     * @param array<string, Variable>                                                    $annotated
     * @param array<string, array{type: ?string, required: ?bool, description: ?string}> $native
     *
     * @return array<string, Variable>
     */
    private function mergeVariables(array $annotated, array $native): array
    {
        foreach ($native as $name => $documented) {
            $existing = $annotated[$name] ?? null;

            $annotated[$name] = new Variable(
                $name,
                // A documentation comment on an output expression describes a variable without
                // declaring it, so it is neither typed nor required on its own.
                $documented['type'] ?? $existing->type ?? 'mixed',
                $documented['required'] ?? $existing->required ?? false,
                $documented['description'] ?? $existing?->description,
            );
        }

        return $annotated;
    }
}
