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
        Schema::create('cropped_videos', function (Blueprint $table) {
            $table->id();
            $table->string('original_filename');
            $table->string('cropped_filename');
            $table->string('cropped_url');
            $table->float('start_time');
            $table->float('end_time');
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cropped_videos');
    }
};
