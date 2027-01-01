<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some installations used the original standalone SQL without a status column.
        $needsStatus = ! Schema::hasColumn('user_enquiries', 'status');
        $needsDomain = ! Schema::hasColumn('user_enquiries', 'source_domain');
        if ($needsStatus || $needsDomain) {
            Schema::table('user_enquiries', function (Blueprint $table) use ($needsStatus, $needsDomain) {
                if ($needsDomain) {
                    $table->string('source_domain', 253)->nullable();
                }
                if ($needsStatus) {
                    $table->string('status', 20)->default('new');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('user_enquiries', function (Blueprint $table) {
            $table->dropColumn('source_domain');
        });
    }
};
