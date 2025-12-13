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

namespace TwigDoc\Twig;

use Twig\Environment;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\NodeVisitor\NodeVisitorInterface;
use TwigDoc\Parser\AnnotationParser;

final class NodeVisitor implements NodeVisitorInterface
{
    private readonly AnnotationParser $parser;

    public function __construct()
    {
        $this->parser = new AnnotationParser();
    }

    public function enterNode(Node $node, Environment $env): Node
    {
        if ($node instanceof ModuleNode) {
            $source = $node->getSourceContext();
            if (null === $source) {
                return $node;
            }
            $definition = $this->parser->parse($source->getCode(), $source->getName());

            if (null !== $definition) {
                // Store the definition in the node for later processing
                $node->setAttribute('twigdoc_definition', $definition);
                $node->setAttribute('twigdoc_template_name', $source->getName());
            }
        }

        return $node;
    }

    public function leaveNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    public function getPriority(): int
    {
        return 0;
    }
}
