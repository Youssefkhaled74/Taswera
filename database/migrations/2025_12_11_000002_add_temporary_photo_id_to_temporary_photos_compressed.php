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
        Schema::table('temporary_photos_compressed', function (Blueprint $table) {
            $table->unsignedBigInteger('temporary_photo_id')->nullable()->after('photo_id');
            $table->foreign('temporary_photo_id')->references('id')->on('temporary_photos')->onDelete('cascade');
            $table->index('temporary_photo_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('temporary_photos_compressed', function (Blueprint $table) {
            $table->dropForeign(['temporary_photo_id']);
            $table->dropIndex(['temporary_photo_id']);
            $table->dropColumn('temporary_photo_id');
        });
    }
};
