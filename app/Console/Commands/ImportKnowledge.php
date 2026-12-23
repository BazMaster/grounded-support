<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Knowledge\KnowledgeImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('knowledge:import')]
#[Description('Rebuild the search index from the Markdown files in knowledge/')]
final class ImportKnowledge extends Command
{
    public function handle(KnowledgeImporter $importer): int
    {
        $counts = $importer->import(config()->string('assistant.knowledge_path'));

        $this->components->info("Imported {$counts['documents']} documents and {$counts['passages']} passages. Removed hostile text from {$counts['filtered']}.");

        return self::SUCCESS;
    }
}
