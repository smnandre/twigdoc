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

    public function parse(string $source, string $path = ''): ?TemplateDefinition
    {
        // Extract all Twig comments {# ... #}
        if (!preg_match_all('/\{#(.*?)#\}/s', $source, $matches)) {
            return null;
        }

        $variables = [];
        $description = null;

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

        if (empty($variables) && null === $description) {
            return null;
        }

        return new TemplateDefinition($path, $variables, $description);
    }
}
