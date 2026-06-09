<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_logs', function (Blueprint $table): void {
            $table->string('correlation_id', 36)->nullable()->after('id');
            $table->index('correlation_id', 'api_logs_correlation_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('api_logs', function (Blueprint $table): void {
            $table->dropIndex('api_logs_correlation_id_index');
            $table->dropColumn('correlation_id');
        });
    }
};
