<?php
// SIGED — registro de frequência por aula, sem alterar tabelas de faltas acumuladas.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('siged_daily_attendance', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('discipline_id');
            $table->unsignedBigInteger('enrollment_id');
            $table->date('lesson_date');
            $table->unsignedSmallInteger('lesson_number');
            $table->string('status', 16);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by');
            $table->timestamps();
            $table->unique(['class_id', 'discipline_id', 'lesson_date', 'lesson_number', 'enrollment_id'], 'siged_attendance_unique');
        });
        DB::statement("ALTER TABLE siged_daily_attendance ADD CONSTRAINT siged_attendance_status_check CHECK (status IN ('present','absent','justified'))");
        DB::statement("ALTER TABLE siged_daily_attendance ADD CONSTRAINT siged_attendance_lesson_check CHECK (lesson_number BETWEEN 1 AND 20)");
    }

    public function down(): void
    {
        Schema::dropIfExists('siged_daily_attendance');
    }
};
