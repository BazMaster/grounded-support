<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Handoff;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('handoffs:list {--limit=20} {--date= : Only this day in UTC (YYYY-MM-DD)}')]
#[Description('Show the newest questions passed to a person')]
final class ListHandoffs extends Command
{
    public function handle(): int
    {
        $query = Handoff::query();
        $date = $this->option('date');

        if ($date !== null || $this->input->hasParameterOption('--date')) {
            if (! is_string($date)
                || preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $parts) !== 1
                || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                $this->error('Invalid date. Use YYYY-MM-DD.');

                return self::INVALID;
            }

            $query->whereDate('created_at', $date);
        }

        $rows = $query->latest('id')->limit((int) $this->option('limit'))->get()
            ->map(fn (Handoff $handoff): array => [$handoff->reference, (string) $handoff->created_at, $handoff->question, $handoff->note ?? '']);

        if ($rows->isEmpty()) {
            $this->components->info('No handoffs to show'.(is_string($date) ? " for {$date} (UTC)." : '.'));

            return self::SUCCESS;
        }

        $this->table(['Reference', 'Time (UTC)', 'Question', 'Note'], $rows);

        return self::SUCCESS;
    }
}
