<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory\Symfony\Command;

use Kaveraa\SlugHistory\SlugHistory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'slugs:check',
    description: 'Dit où mène une adresse aujourd\'hui.',
)]
final class CheckCommand extends Command
{
    public function __construct(private readonly SlugHistory $history)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('path', InputArgument::REQUIRED, 'L\'adresse à vérifier.')
            ->addOption('scope', null, InputOption::VALUE_REQUIRED, 'La portée, pour un site multilingue.', '');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $path = (string) $input->getArgument('path');
        $target = $this->history->newPathFor($path, (string) $input->getOption('scope'));

        $io->writeln($target === null
            ? sprintf('%s ne mène à aucune redirection.', $path)
            : sprintf('%s -> %s', $path, $target));

        return Command::SUCCESS;
    }
}
