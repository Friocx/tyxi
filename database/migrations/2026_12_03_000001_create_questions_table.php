<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('stem_hash', 64)->unique();
            $table->string('domain')->index();
            $table->string('subtopic')->nullable()->index();
            $table->text('question');
            $table->text('option_a');
            $table->text('option_b');
            $table->text('option_c');
            $table->text('option_d');
            $table->text('option_e')->nullable();
            $table->string('correct_answer', 1);
            $table->text('explanation')->nullable();
            $table->string('source_file');
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->timestamp('last_reviewed')->nullable();
            $table->boolean('flagged_as_error')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
