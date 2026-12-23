<?php

declare(strict_types=1);

namespace App\Models;

use App\Knowledge\Corpus;
use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One section of a document: the unit that is searched and cited.
 *
 * @property int $id
 * @property string $key for example "returns#return-window"
 * @property Corpus $corpus
 * @property int $position
 * @property string $heading
 * @property string $content
 * @property ?string $removed
 * @property Document $document
 */
final class Passage extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['embedding', 'search'];

    /** @return BelongsTo<Document, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'corpus' => Corpus::class,
            'embedding' => AsVector::class,
        ];
    }
}
