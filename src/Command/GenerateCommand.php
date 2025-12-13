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

namespace TwigDoc\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TwigDoc\Generator\HtmlGenerator;
use TwigDoc\Generator\MarkdownGenerator;
use TwigDoc\Parser\AnnotationParser;
use TwigDoc\Parser\TemplateDefinition;

#[AsCommand('generate')]
final class GenerateCommand extends Command
{
    private readonly AnnotationParser $parser;
    private readonly MarkdownGenerator $mdGenerator;
    private readonly HtmlGenerator $htmlGenerator;

    public function __construct()
    {
        parent::__construct();
        $this->parser = new AnnotationParser();
        $this->mdGenerator = new MarkdownGenerator();
        $this->htmlGenerator = new HtmlGenerator();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Generate documentation from Twig templates')
            ->addArgument('templates', InputArgument::OPTIONAL, 'Path to templates directory', 'templates')
            ->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Output directory', 'docs')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'Output format (html or markdown)', 'html')
            ->addOption('include-empty', null, InputOption::VALUE_NONE, 'Include templates without TwigDoc annotations');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $templatesDir = $input->getArgument('templates');
        assert(is_string($templatesDir));
        $outputDir = $input->getOption('output');
        assert(is_string($outputDir));
        $format = $input->getOption('format');
        $includeEmpty = (bool) $input->getOption('include-empty');

        if (!in_array($format, ['html', 'markdown'], true)) {
            $io->error('Format must be either "html" or "markdown"');

            return Command::FAILURE;
        }

        if (!is_dir($templatesDir)) {
            $io->error("Templates directory not found: {$templatesDir}");

            return Command::FAILURE;
        }

        // Find all .twig files
        $templates = $this->findTemplates($templatesDir);

        if (empty($templates)) {
            $io->warning('No Twig templates found');

            return Command::SUCCESS;
        }

        $io->info(sprintf('Found %d template(s)', count($templates)));

        // Create output directory
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $definitions = [];
        $documented = 0;
        $placeholders = 0;
        $skipped = 0;

        foreach ($templates as $templatePath) {
            $source = file_get_contents($templatePath);
            if (false === $source) {
                ++$skipped;
                if ($output->isVeryVerbose()) {
                    $io->warning(sprintf('Unable to read template: %s', $templatePath));
                }
                continue;
            }
            $relativePath = str_replace($templatesDir.'/', '', $templatePath);
            $definition = $this->parser->parse($source, $relativePath);

            if (null !== $definition) {
                $definitions[] = $definition;
                ++$documented;
                if ($output->isVeryVerbose()) {
                    $io->text(sprintf('Documented: %s', $relativePath));
                }
                continue;
            }

            if ($includeEmpty) {
                $definitions[] = new TemplateDefinition($relativePath);
                ++$placeholders;
                if ($output->isVeryVerbose()) {
                    $io->text(sprintf('Placeholder added: %s', $relativePath));
                }
                continue;
            }

            ++$skipped;
            if ($output->isVeryVerbose()) {
                $io->text(sprintf('Skipped (no annotations): %s', $relativePath));
            }
        }

        $io->info(sprintf('Documented %d template(s)', $documented));

        if ($placeholders > 0) {
            $io->info(sprintf('Added placeholder docs for %d template(s)', $placeholders));
        }

        if ($skipped > 0) {
            $message = sprintf('Skipped %d template(s) with no TwigDoc annotations', $skipped);
            if (!$includeEmpty) {
                $message .= ' (use --include-empty to include them)';
            }
            $io->warning($message);
        }

        if ('html' === $format) {
            $this->htmlGenerator->generate($definitions, $outputDir);
            $io->success("HTML documentation generated in {$outputDir}/index.html");
        } else {
            $this->generateMarkdown($definitions, $outputDir, $io);
            $io->success("Markdown documentation generated in {$outputDir}");
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<int, TemplateDefinition> $definitions
     */
    private function generateMarkdown(array $definitions, string $outputDir, SymfonyStyle $io): void
    {
        $generated = 0;
        foreach ($definitions as $definition) {
            $markdown = $this->mdGenerator->generateTemplate($definition);

            // Simple logic to keep folder structure in MD output if needed
            // For now, flattening or recreating structure logic resides here
            // This mirrors previous behavior but slightly refactored
            $mdPath = $outputDir.'/'.preg_replace('/\.twig$/', '.md', $definition->path);
            $mdDir = dirname($mdPath);

            if (!is_dir($mdDir)) {
                mkdir($mdDir, 0755, true);
            }

            file_put_contents($mdPath, $markdown);
            ++$generated;
        }

        $indexMarkdown = $this->mdGenerator->generateIndex($definitions);
        file_put_contents($outputDir.'/index.md', $indexMarkdown);
    }

    /**
     * @return array<string>
     */
    private function findTemplates(string $directory): array
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                $directory,
                \FilesystemIterator::SKIP_DOTS
                | \FilesystemIterator::CURRENT_AS_FILEINFO
                | \FilesystemIterator::FOLLOW_SYMLINKS
            )
        );

        $regex = new \RegexIterator($iterator, '/^.+\.twig$/i', \RegexIterator::MATCH);

        $basePath = realpath($directory);
        $normalizedBasePath = false === $basePath ? str_replace('\\', '/', $directory) : str_replace('\\', '/', $basePath);
        $normalizedBasePath = rtrim($normalizedBasePath, '/');

        $templates = [];
        foreach ($regex as $file) {
            if ($file instanceof \SplFileInfo) {
                $realPath = $file->getRealPath();
                if (false === $realPath) {
                    continue;
                }
                $fullPath = str_replace('\\', '/', $realPath);
                $relative = ltrim(str_replace($normalizedBasePath, '', $fullPath), '/');
                if ($this->containsHiddenSegment($relative)) {
                    continue;
                }
                $templates[] = $file->getPathname();
            }
        }

        return $templates;
    }

    private function containsHiddenSegment(string $path): bool
    {
        $normalized = str_replace('\\', '/', $path);
        foreach (explode('/', $normalized) as $segment) {
            if ('' === $segment) {
                continue;
            }
            if (str_starts_with($segment, '.')) {
                return true;
            }
        }

        return false;
    }
}
