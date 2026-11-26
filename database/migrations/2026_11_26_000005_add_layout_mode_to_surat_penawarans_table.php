<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_penawarans', function (Blueprint $table) {
            $table->string('layout_mode', 20)->default('standard')->after('tipe_surat');
            $table->json('custom_sections')->nullable()->after('prompt_ai');
        });
    }

    public function down(): void
    {
        Schema::table('surat_penawarans', function (Blueprint $table) {
            $table->dropColumn(['layout_mode', 'custom_sections']);
        });
    }
};
