<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory\Laravel\Console;

use Illuminate\Console\Command;
use Kaveraa\SlugHistory\CsvImporter;
use Kaveraa\SlugHistory\SlugHistory;

/**
 * php artisan slugs:import anciennes-adresses.csv
 */
final class ImportCommand extends Command
{
    protected $signature = 'slugs:import {file : Le fichier CSV : type, id, ancien slug, slug actuel, portée}';

    protected $description = 'Importe des anciennes adresses depuis un fichier CSV';

    public function handle(SlugHistory $history): int
    {
        $file = (string) $this->input->getArgument('file');

        if (!is_readable($file)) {
            $this->error(sprintf('Impossible de lire "%s".', $file));

            return self::FAILURE;
        }

        [$imported, $skipped] = (new CsvImporter($history))->import($file);

        $this->info(sprintf('%d ancienne(s) adresse(s) importée(s).', $imported));

        if ($skipped !== []) {
            $this->warn(sprintf('Ligne(s) ignorée(s) : %s.', implode(', ', $skipped)));
        }

        return self::SUCCESS;
    }
}
