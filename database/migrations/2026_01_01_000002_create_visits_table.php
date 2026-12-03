<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->string('visit_number', 30)->unique();
            $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
            $table->string('purpose');
            $table->string('person_to_meet');
            $table->date('visit_date')->index();
            $table->time('check_in_time');
            $table->string('signature')->nullable();
            $table->string('status', 30)->default('Menunggu')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
