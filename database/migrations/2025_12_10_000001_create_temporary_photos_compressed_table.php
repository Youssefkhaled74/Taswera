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
        Schema::create('temporary_photos_compressed', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('barcode_prefix', 32);
            $table->string('file_path');
            $table->string('original_filename')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->foreign('uploaded_by')->references('id')->on('staff')->onDelete('set null');
            $table->unsignedBigInteger('branch_id');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            // Link to main photos table after approval
            $table->unsignedBigInteger('photo_id')->nullable();
            $table->foreign('photo_id')->references('id')->on('photos')->onDelete('set null');
            $table->boolean('is_edited')->default(false);
            $table->string('status')->default('pending');
            $table->string('sync_status')->default('pending');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('barcode_prefix');
            $table->index('status');
            $table->index('uploaded_by');
            $table->index('branch_id');
            $table->index('photo_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('temporary_photos_compressed');
    }
};
