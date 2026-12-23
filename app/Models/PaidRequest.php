<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $model
 * @property int $cost_microdollars
 * @property bool $settled
 */
final class PaidRequest extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['settled' => 'boolean'];
    }
}
