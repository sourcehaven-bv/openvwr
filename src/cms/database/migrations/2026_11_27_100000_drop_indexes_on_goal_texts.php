<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('avg_goals', static function (Blueprint $table): void {
            $table->dropIndex('avg_goals_goal_index');
        });
        Schema::table('wpg_goals', static function (Blueprint $table): void {
            $table->dropIndex('wpg_goals_description_index');
        });
    }

    public function down(): void
    {
        Schema::table('avg_goals', static function (Blueprint $table): void {
            $table->index('goal', 'avg_goals_goal_index');
        });
        Schema::table('wpg_goals', static function (Blueprint $table): void {
            $table->index('description', 'wpg_goals_description_index');
        });
    }
};
