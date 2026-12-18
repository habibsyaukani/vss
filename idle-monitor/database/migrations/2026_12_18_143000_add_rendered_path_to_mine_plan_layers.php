<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mine_plan_layers') && !Schema::hasColumn('mine_plan_layers', 'rendered_path')) {
            Schema::table('mine_plan_layers', function (Blueprint $table) {
                $table->string('rendered_path', 500)->nullable()->after('file_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mine_plan_layers') && Schema::hasColumn('mine_plan_layers', 'rendered_path')) {
            Schema::table('mine_plan_layers', function (Blueprint $table) {
                $table->dropColumn('rendered_path');
            });
        }
    }
};
