<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A question passed to a person.
 *
 * @property string $reference
 * @property string $question
 * @property ?string $note
 * @property Carbon $created_at
 */
final class Handoff extends Model
{
    protected $guarded = [];
}
