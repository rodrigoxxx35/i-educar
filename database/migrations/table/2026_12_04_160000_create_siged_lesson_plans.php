<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('siged_lesson_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('discipline_id');
            $table->date('lesson_date');
            $table->unsignedSmallInteger('lesson_number');
            $table->string('title', 200);
            $table->text('bncc_codes')->nullable();
            $table->text('objectives');
            $table->text('content');
            $table->text('methodology')->nullable();
            $table->text('resources')->nullable();
            $table->text('assessment')->nullable();
            $table->string('status', 16);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by');
            $table->timestamps();
            $table->unique(['class_id','discipline_id','lesson_date','lesson_number'], 'siged_lesson_plans_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siged_lesson_plans');
    }
};
