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
        Schema::create('ptns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type'); // PTN, Poltekkes
            $table->string('province');
            $table->string('city');
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('website')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('ptn_faculties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ptn_id')->constrained('ptns')->onDelete('cascade');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('ptn_study_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained('ptn_faculties')->onDelete('cascade');
            $table->string('name');
            $table->string('level')->default('S1');
            $table->string('accreditation')->nullable();
            $table->timestamps();
        });

        Schema::create('ptn_ukms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ptn_id')->constrained('ptns')->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('ptn_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ptn_id')->constrained('ptns')->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ptn_activities');
        Schema::dropIfExists('ptn_ukms');
        Schema::dropIfExists('ptn_study_programs');
        Schema::dropIfExists('ptn_faculties');
        Schema::dropIfExists('ptns');
    }
};
