<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            // Bedragen zijn gevoelig: versleuteld opgeslagen (encrypted cast), daarom text.
            $table->text('gross_amount')->nullable();
            $table->text('net_amount')->nullable();
            $table->decimal('hours', 6, 2)->nullable();
            // Pad op de privé-disk (storage/app/private), nooit publiek bereikbaar.
            $table->string('file_path');
            $table->string('file_hash', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payslips');
    }
};
