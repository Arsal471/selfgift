<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });

        // Existing gifts become plain actions worth 1.
        Schema::table('gifts', function (Blueprint $table) {
            $table->string('type', 20)->default('action')->after('note');
            $table->unsignedInteger('value')->default(1)->after('type');
            $table->foreignId('category_id')->nullable()->after('special_day_id')->constrained()->nullOnDelete();

            $table->index(['user_id', 'type', 'given_on']);
        });

        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('type', 20);
            $table->unsignedInteger('target');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();

            $table->index(['user_id', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goals');
        Schema::table('gifts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropIndex(['user_id', 'type', 'given_on']);
            $table->dropColumn(['type', 'value']);
        });
        Schema::dropIfExists('categories');
    }
};
