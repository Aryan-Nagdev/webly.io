<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_files', function (Blueprint $table) {
            $table->boolean('is_relevant')->default(true)->after('extraction_error');
            $table->text('relevance_reason')->nullable()->after('is_relevant');
            $table->string('user_decision')->default('auto')->after('relevance_reason'); // auto | pending | use | skip
        });
    }

    public function down(): void
    {
        Schema::table('business_files', function (Blueprint $table) {
            $table->dropColumn(['is_relevant', 'relevance_reason', 'user_decision']);
        });
    }
};
