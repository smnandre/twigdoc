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
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TwigDoc\Parser\AnnotationParser;

#[AsCommand('show')]
final class ShowCommand extends Command
{
    protected static string $defaultName = 'show';

    private readonly AnnotationParser $parser;

    public function __construct()
    {
        parent::__construct();
        $this->parser = new AnnotationParser();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Show documentation for a specific template')
            ->addArgument('template', InputArgument::REQUIRED, 'Path to template file');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $templatePath = $input->getArgument('template');
        assert(is_string($templatePath));

        if (!file_exists($templatePath)) {
            $io->error("Template not found: {$templatePath}");

            return Command::FAILURE;
        }

        $source = file_get_contents($templatePath);
        if (false === $source) {
            $io->error("Failed to read template: {$templatePath}");

            return Command::FAILURE;
        }

        $definition = $this->parser->parse($source, $templatePath);

        if (null === $definition) {
            $io->warning('No documentation found in template');

            return Command::SUCCESS;
        }

        $io->title($definition->path);

        if (null !== $definition->description) {
            $io->text($definition->description);
            $io->newLine();
        }

        if (empty($definition->variables)) {
            $io->text('No documented variables');
        } else {
            $table = new Table($output);
            $table->setHeaders(['Variable', 'Type', 'Required', 'Description']);

            foreach ($definition->variables as $variable) {
                $table->addRow([
                    '$'.$variable->name,
                    $variable->type,
                    $variable->required ? 'Yes' : 'No',
                    $variable->description ?? '-',
                ]);
            }

            $table->render();
        }

        $this->renderDocumentation($output, $io, 'Blocks', 'Block', $definition->blocks);
        $this->renderDocumentation($output, $io, 'Macros', 'Macro', $definition->macros);

        return Command::SUCCESS;
    }

    /**
     * @param array<string, string> $documented
     */
    private function renderDocumentation(OutputInterface $output, SymfonyStyle $io, string $title, string $header, array $documented): void
    {
        if (empty($documented)) {
            return;
        }

        $io->newLine();
        $io->section($title);

        $table = new Table($output);
        $table->setHeaders([$header, 'Description']);

        foreach ($documented as $name => $documentation) {
            $table->addRow([$name, $documentation]);
        }

        $table->render();
    }
}
