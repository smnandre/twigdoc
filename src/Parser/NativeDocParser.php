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

use Twig\Environment;
use Twig\Error\Error;
use Twig\Loader\ArrayLoader;
use Twig\Node\BlockNode;
use Twig\Node\Expression\Variable\ContextVariable;
use Twig\Node\MacroNode;
use Twig\Node\Node;
use Twig\Node\PrintNode;
use Twig\Node\TypeNode;
use Twig\Source;

/**
 * Reads the documentation comments Twig 3.29 attaches to parsed nodes.
 */
final class NativeDocParser
{
    private readonly Environment $environment;

    public function __construct()
    {
        // Templates are parsed for their shape, never compiled. Optimizations replace nodes and
        // documentation is not carried over to the replacement; autoescaping wraps every output
        // expression in an escape filter, which hides the variable being printed.
        $this->environment = new Environment(new ArrayLoader(), ['optimizations' => 0, 'autoescape' => false]);
    }

    /**
     * @return array{
     *     variables: array<string, array{type: ?string, required: ?bool, description: ?string}>,
     *     blocks: array<string, string>,
     *     macros: array<string, string>,
     * }
     */
    public function parse(string $source, string $path = ''): array
    {
        $collected = ['variables' => [], 'blocks' => [], 'macros' => []];

        try {
            $module = $this->environment->parse($this->environment->tokenize(new Source($source, $path)));
        } catch (Error) {
            return $collected;
        }

        $this->collect($module, $collected);

        return $collected;
    }

    /**
     * @param array{
     *     variables: array<string, array{type: ?string, required: ?bool, description: ?string}>,
     *     blocks: array<string, string>,
     *     macros: array<string, string>,
     * } $collected
     */
    private function collect(Node $node, array &$collected): void
    {
        if ($node instanceof BlockNode) {
            $this->collectNamed($node, $collected['blocks']);
        }

        if ($node instanceof MacroNode) {
            $this->collectNamed($node, $collected['macros']);
        }

        if ($node instanceof TypeNode) {
            $name = $node->getAttribute('name');
            $type = $node->getAttribute('type');
            $optional = $node->getAttribute('optional');

            if (is_string($name) && is_string($type) && is_bool($optional)) {
                $collected['variables'][$name] = [
                    'type' => $type,
                    'required' => !$optional,
                    'description' => $node->getDocumentation() ?? ($collected['variables'][$name]['description'] ?? null),
                ];
            }
        }

        if ($node instanceof PrintNode) {
            $expr = $node->getNode('expr');
            $documentation = $node->getDocumentation();

            if (null !== $documentation && $expr instanceof ContextVariable) {
                $name = $expr->getAttribute('name');

                if (is_string($name)) {
                    $collected['variables'][$name] ??= ['type' => null, 'required' => null, 'description' => null];
                    $collected['variables'][$name]['description'] ??= $documentation;
                }
            }
        }

        foreach ($node as $child) {
            $this->collect($child, $collected);
        }
    }

    /**
     * @param array<string, string> $target
     */
    private function collectNamed(Node $node, array &$target): void
    {
        $name = $node->getAttribute('name');
        $documentation = $node->getDocumentation();

        if (is_string($name) && null !== $documentation) {
            $target[$name] = $documentation;
        }
    }
}
