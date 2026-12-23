<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paid_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('model');
            // Millionths of a US dollar. Holds the worst case until the real usage is known.
            $table->unsignedBigInteger('cost_microdollars');
            $table->boolean('settled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paid_requests');
    }
};
