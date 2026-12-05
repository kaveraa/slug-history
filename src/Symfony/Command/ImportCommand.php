<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory\Symfony\Command;

use Kaveraa\SlugHistory\CsvImporter;
use Kaveraa\SlugHistory\SlugHistory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'slugs:import',
    description: 'Importe des anciennes adresses depuis un fichier CSV.',
)]
final class ImportCommand extends Command
{
    public function __construct(private readonly SlugHistory $history)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'Le fichier CSV : type, id, ancien slug, slug actuel, portée.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');

        if (!is_readable($file)) {
            $io->error(sprintf('Impossible de lire "%s".', $file));

            return Command::FAILURE;
        }

        [$imported, $skipped] = (new CsvImporter($this->history))->import($file);

        $io->success(sprintf('%d ancienne(s) adresse(s) importée(s).', $imported));

        if ($skipped !== []) {
            $io->warning(sprintf('Ligne(s) ignorée(s) : %s.', implode(', ', $skipped)));
        }

        return Command::SUCCESS;
    }
}
