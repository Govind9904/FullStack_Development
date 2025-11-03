<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('merged_videos', function (Blueprint $table) {
            $table->id();
            $table->string('file_name'); // system-generated file name, e.g. merged_1730000000.mp4
            $table->string('file_path'); // stored or public path to merged video
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('merged_videos');
    }
};
