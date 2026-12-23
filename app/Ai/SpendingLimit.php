<?php

declare(strict_types=1);

namespace App\Ai;

use App\Models\PaidRequest;
use Illuminate\Support\Facades\DB;

/** Counts paid requests of the current month and stops them before the limit is passed. */
final readonly class SpendingLimit
{
    public function __construct(private int $monthlyLimitMicrodollars) {}

    /**
     * Books the worst case before the request is sent.
     *
     * @throws SpendingLimitReached
     */
    public function reserve(string $model, int $worstCaseMicrodollars): PaidRequest
    {
        return DB::transaction(function () use ($model, $worstCaseMicrodollars): PaidRequest {
            // One request at a time checks the sum, so parallel requests cannot pass the limit together.
            DB::select("SELECT pg_advisory_xact_lock(hashtext('paid_requests'))");

            if ($this->spent() + $worstCaseMicrodollars > $this->monthlyLimitMicrodollars) {
                throw new SpendingLimitReached('The monthly spending limit is reached. No request was sent.');
            }

            return PaidRequest::query()->create(['model' => $model, 'cost_microdollars' => $worstCaseMicrodollars]);
        });
    }

    /** Replaces the worst case with the real cost. If a request fails, the worst case stays booked. */
    public function settle(PaidRequest $request, int $costMicrodollars): void
    {
        $request->update(['cost_microdollars' => $costMicrodollars, 'settled' => true]);
    }

    public function spent(): int
    {
        return (int) PaidRequest::query()->where('created_at', '>=', now()->startOfMonth())->sum('cost_microdollars');
    }
}
