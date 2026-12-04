<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('siged_document_protocols',function(Blueprint $table){
            $table->uuid('code')->primary();
            $table->unsignedBigInteger('school_id')->index();
            $table->string('document_type',20);
            $table->unsignedBigInteger('issued_by');
            $table->text('payload');
            $table->char('digest',64);
            $table->timestamp('created_at');
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedBigInteger('revoked_by')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('siged_document_protocols'); }
};
