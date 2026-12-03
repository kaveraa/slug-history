<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory\Laravel\Console;

use Illuminate\Console\Command;
use Kaveraa\SlugHistory\SlugHistory;

/**
 * php artisan slugs:check /blog/mon-artcile --scope=fr
 */
final class CheckCommand extends Command
{
    protected $signature = 'slugs:check {path : L\'adresse à vérifier} {--scope= : La portée, pour un site multilingue}';

    protected $description = 'Dit où mène une adresse aujourd\'hui';

    public function handle(SlugHistory $history): int
    {
        $path = (string) $this->input->getArgument('path');
        $target = $history->newPathFor($path, (string) $this->input->getOption('scope'));

        if ($target === null) {
            $this->info(sprintf('%s ne mène à aucune redirection.', $path));

            return self::SUCCESS;
        }

        $this->info(sprintf('%s -> %s', $path, $target));

        return self::SUCCESS;
    }
}
