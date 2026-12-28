<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Knowledge\KnowledgeImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('knowledge:import {--with-raw : also keep an unfiltered copy, needed to evaluate old versions}')]
#[Description('Rebuild the search index from the Markdown files in knowledge/')]
final class ImportKnowledge extends Command
{
    public function handle(KnowledgeImporter $importer): int
    {
        $result = $importer->import(config()->string('assistant.knowledge_path'), (bool) $this->option('with-raw'));

        $this->components->info("Imported {$result['documents']} documents and {$result['passages']} passages.");

        foreach ($result['unheaded'] as $file) {
            $this->components->warn("{$file} has no ## headings. Add headings to improve source citations.");
        }

        foreach ($result['removed'] as $passage => $text) {
            $this->components->warn("Kept away from the model in {$passage}: {$text}");
        }

        return self::SUCCESS;
    }
}
