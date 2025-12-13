<?php

declare(strict_types=1);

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
            if ($source === null) {
                return $node;
            }
            $definition = $this->parser->parse($source->getCode(), $source->getName());

            if ($definition !== null) {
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
