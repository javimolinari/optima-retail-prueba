<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_logs', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');

            $table->id();
            $table->foreignId('incident_id');
            $table->string('action', 40);
            $table->string('old_value', 32)->nullable();
            $table->string('new_value', 32)->nullable();
            $table->string('user_name', 120);
            $table->json('metadata')->nullable();
            // No updated_at: logs are immutable.
            $table->timestamp('created_at')->useCurrent();

            // Declared before the foreign key so it also serves as its index.
            $table->index(['incident_id', 'created_at']);
            $table->foreign('incident_id')->references('id')->on('incidents')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_logs');
    }
};
