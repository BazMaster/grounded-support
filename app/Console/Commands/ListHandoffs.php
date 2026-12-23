<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Handoff;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('handoffs:list {--limit=20}')]
#[Description('Show the newest questions passed to a person')]
final class ListHandoffs extends Command
{
    public function handle(): int
    {
        $rows = Handoff::query()->latest('id')->limit((int) $this->option('limit'))->get()
            ->map(fn (Handoff $handoff): array => [$handoff->reference, (string) $handoff->created_at, $handoff->question, $handoff->note ?? '']);

        $this->table(['Reference', 'Time', 'Question', 'Note'], $rows);

        return self::SUCCESS;
    }
}
