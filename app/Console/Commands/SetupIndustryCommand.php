<?php

namespace App\Console\Commands;

use App\Support\MilliIndustry;
use Illuminate\Console\Command;

class SetupIndustryCommand extends Command
{
    protected $signature = 'milli:setup {industry : original|fashion|menswear|womenswear|kids|streetwear|jewellery|beauty|accessories|homeware} {--force : Apply without asking}';

    protected $description = 'Apply a Milli catalogue demo pack (content files only; images are never overwritten).';

    public function handle(): int
    {
        $industry = strtolower((string) $this->argument('industry'));
        if (! in_array($industry, MilliIndustry::SLUGS, true)) {
            $this->error('Catalogue must be one of: '.implode(', ', MilliIndustry::SLUGS));

            return self::FAILURE;
        }

        $this->line("The {$industry} demo pack makes these changes:");
        foreach (MilliIndustry::summary($industry) as $line) {
            $this->line('  - '.$line);
        }
        $this->line('Edits you made to those pages and Setting fields are lost. Run milli:setup fashion or milli:setup original to return to a shipped baseline.');

        if (! $this->option('force') && ! $this->confirm('Continue?', false)) {
            $this->warn('Cancelled. Nothing was changed.');

            return self::FAILURE;
        }

        if (! MilliIndustry::apply($industry)) {
            $this->error('Could not apply the '.$industry.' demo pack.');

            return self::FAILURE;
        }

        $this->info("Milli catalogue set to {$industry}.");

        return self::SUCCESS;
    }
}
