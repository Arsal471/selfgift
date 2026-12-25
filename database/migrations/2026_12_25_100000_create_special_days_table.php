<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('special_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->date('date');
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });

        Schema::table('gifts', function (Blueprint $table) {
            $table->foreignId('special_day_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gifts', fn (Blueprint $table) => $table->dropConstrainedForeignId('special_day_id'));
        Schema::dropIfExists('special_days');
    }
};
