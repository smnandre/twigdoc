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

namespace TwigDoc\Generator;

use TwigDoc\Parser\TemplateDefinition;

final class MarkdownGenerator
{
    /**
     * Generate markdown documentation for a template.
     */
    public function generateTemplate(TemplateDefinition $definition): string
    {
        $markdown = "# {$definition->path}\n\n";

        if (null !== $definition->description) {
            $markdown .= "{$definition->description}\n\n";
        }

        if (empty($definition->variables)) {
            $markdown .= "_No documented variables._\n";
        } else {
            $markdown .= "## Variables\n\n";
            $markdown .= "| Variable | Type | Required | Description |\n";
            $markdown .= "|----------|------|----------|-------------|\n";

            foreach ($definition->variables as $variable) {
                $required = $variable->required ? 'Yes' : 'No';
                $description = $variable->description ?? '-';
                $type = $variable->type;

                $markdown .= sprintf(
                    "| `\$%s` | `%s` | %s | %s |\n",
                    $variable->name,
                    $type,
                    $required,
                    $this->inlineDocumentation($description)
                );
            }
        }

        $markdown .= $this->generateDocumentationSection('Blocks', 'Block', $definition->blocks);
        $markdown .= $this->generateDocumentationSection('Macros', 'Macro', $definition->macros);

        return $markdown;
    }

    /**
     * @param array<string, string> $documented
     */
    private function generateDocumentationSection(string $title, string $header, array $documented): string
    {
        if (empty($documented)) {
            return '';
        }

        $markdown = "\n## {$title}\n\n";
        $markdown .= "| {$header} | Description |\n";
        $markdown .= "|-------|-------------|\n";

        foreach ($documented as $name => $documentation) {
            $markdown .= sprintf("| `%s` | %s |\n", $name, $this->inlineDocumentation($documentation));
        }

        return $markdown;
    }

    /**
     * Documentation comments can span several lines; a table cell cannot.
     */
    private function inlineDocumentation(string $documentation): string
    {
        return str_replace("\n", ' ', $documentation);
    }

    /**
     * Generate index page with all templates.
     *
     * @param array<TemplateDefinition> $definitions
     */
    public function generateIndex(array $definitions): string
    {
        $markdown = "# Template Documentation\n\n";

        if (empty($definitions)) {
            $markdown .= "_No documented templates found._\n";

            return $markdown;
        }

        $markdown .= "## Templates\n\n";

        foreach ($definitions as $definition) {
            $varCount = count($definition->variables);
            $desc = $definition->description ?? 'No description';

            $markdown .= sprintf(
                "- [%s](%s) - %s (%d variables)\n",
                $definition->path,
                $this->getMarkdownPath($definition->path),
                $desc,
                $varCount
            );
        }

        return $markdown;
    }

    /**
     * Convert template path to markdown file path.
     */
    private function getMarkdownPath(string $templatePath): string
    {
        // Convert templates/user/profile.twig to user/profile.md
        $path = preg_replace('/\.twig$/', '.md', $templatePath);
        assert(is_string($path));
        $path = preg_replace('/^templates\//', '', $path);
        assert(is_string($path));

        return $path;
    }
}
