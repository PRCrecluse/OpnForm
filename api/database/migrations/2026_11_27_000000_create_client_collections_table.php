<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('client_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('submission_id')->nullable()->constrained('form_submissions')->nullOnDelete();
            $table->uuid('token')->unique();
            $table->uuid('request_id')->index();
            $table->string('recipient_email')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
            $table->index(['due_at', 'reminded_at', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_collections');
    }
};
