<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('theme_accent', 20)->default('#0f766e');
            $table->string('theme_sidebar_from', 20)->default('#0b4f49');
            $table->string('theme_sidebar_to', 20)->default('#0f766e');
            $table->string('theme_sidebar_text', 20)->default('#ffffff');
            $table->string('theme_topbar_bg', 20)->default('#ffffff');
            $table->string('theme_topbar_text', 20)->default('#1f2937');
            $table->string('theme_font_family', 20)->default('system');
            $table->string('theme_font_size', 10)->default('md');
            $table->string('theme_body_color', 20)->default('#1f2937');
            $table->string('theme_page_bg', 20)->default('#f3f5f7');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'theme_accent', 'theme_sidebar_from', 'theme_sidebar_to',
                'theme_sidebar_text', 'theme_topbar_bg', 'theme_topbar_text',
                'theme_font_family', 'theme_font_size', 'theme_body_color', 'theme_page_bg',
            ]);
        });
    }
};
