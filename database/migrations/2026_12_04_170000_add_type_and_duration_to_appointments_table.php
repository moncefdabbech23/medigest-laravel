<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Type de rendez-vous (consultation, contrôle, opération...) et durée en minutes
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('type', 30)->default('consultation')->after('time');
            $table->unsignedSmallInteger('duration')->default(30)->after('type');   // minutes
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['type', 'duration']);
        });
    }
};
