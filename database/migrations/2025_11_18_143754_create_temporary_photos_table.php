<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates temporary_photos table for staging photo uploads before approval.
     * This table has the same structure as the main photos table.
     */
    public function up(): void
    {
        Schema::create('temporary_photos', function (Blueprint $table) {
            $table->id();
            
            // User relationship - nullable since photo is assigned later
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            
            // Barcode prefix for grouping photos by user
            $table->string('barcode_prefix', 32);
            
            // File storage paths
            $table->string('file_path'); // Full path: /photos/{year}/{month}/{day}/{barcodePrefix}/{filename}
            $table->string('original_filename')->nullable();
            $table->string('thumbnail_path')->nullable();
            
            // Uploaded by staff member
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->foreign('uploaded_by')->references('id')->on('staff')->onDelete('set null');
            
            // Branch assignment
            $table->unsignedBigInteger('branch_id');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            
            // Photo status flags
            $table->boolean('is_edited')->default(false);
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->string('sync_status')->default('pending');
            $table->json('metadata')->nullable();
            
            $table->timestamps();
            
            // Indexes for faster queries
            $table->index('barcode_prefix');
            $table->index('status');
            $table->index('uploaded_by');
            $table->index('branch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('temporary_photos');
    }
};
