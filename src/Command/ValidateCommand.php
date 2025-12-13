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
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TwigDoc\Parser\AnnotationParser;

#[AsCommand('validate')]
final class ValidateCommand extends Command
{
    private readonly AnnotationParser $parser;

    public function __construct()
    {
        parent::__construct();
        $this->parser = new AnnotationParser();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Validate that templates have documentation')
            ->addArgument('templates', InputArgument::OPTIONAL, 'Path to templates directory', 'templates');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $templatesDir = $input->getArgument('templates');
        assert(is_string($templatesDir));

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

        $io->info(sprintf('Validating %d template(s)', count($templates)));

        $undocumented = [];

        foreach ($templates as $templatePath) {
            $source = file_get_contents($templatePath);
            if (false === $source) {
                continue;
            }
            $relativePath = str_replace($templatesDir.'/', '', $templatePath);
            $definition = $this->parser->parse($source, $relativePath);

            if (null === $definition) {
                $undocumented[] = $relativePath;
            }
        }

        if (empty($undocumented)) {
            $io->success('All templates are documented!');

            return Command::SUCCESS;
        }

        $io->error(sprintf('%d template(s) are missing documentation:', count($undocumented)));

        foreach ($undocumented as $template) {
            $io->writeln("  - {$template}");
        }

        return Command::FAILURE;
    }

    /**
     * @return array<string>
     */
    private function findTemplates(string $directory): array
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory)
        );

        $regex = new \RegexIterator($iterator, '/^.+\.twig$/i', \RegexIterator::MATCH);

        $templates = [];
        foreach ($regex as $file) {
            if ($file instanceof \SplFileInfo) {
                $templates[] = $file->getPathname();
            }
        }

        return $templates;
    }
}
