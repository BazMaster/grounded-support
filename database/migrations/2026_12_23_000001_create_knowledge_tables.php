<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureVectorExtensionExists();

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('note')->nullable();
        });

        Schema::create('passages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            // "clean" is used by the product. "raw" still has hostile text and exists only for evaluation.
            $table->string('corpus');
            $table->unsignedInteger('position');
            $table->string('heading');
            $table->text('content');
            $table->text('removed')->nullable();
            $table->vector('embedding', dimensions: 768);
            $table->unique(['corpus', 'key']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE passages ADD COLUMN search tsvector
            GENERATED ALWAYS AS (
                setweight(to_tsvector('english', heading), 'A') || setweight(to_tsvector('english', content), 'B')
            ) STORED
        SQL);
        DB::statement('CREATE INDEX passages_search_index ON passages USING gin (search)');
    }

    public function down(): void
    {
        Schema::dropIfExists('passages');
        Schema::dropIfExists('documents');
    }
};
