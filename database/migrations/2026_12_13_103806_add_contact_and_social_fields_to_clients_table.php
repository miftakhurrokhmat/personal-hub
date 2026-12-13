<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            //
            $table->string('email')->nullable()->after('phone');
            $table->string('website')->nullable()->after('email');
            $table->string('link_fb')->nullable()->after('website');
            $table->string('link_insta')->nullable()->after('link_fb');
            $table->string('link_x')->nullable()->after('link_insta');
            $table->string('link_twitter')->nullable()->after('link_x');
            $table->date('partner_from')->nullable()->after('link_twitter');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            //
            $table->dropColumn([
                'email',
                'website',
                'link_fb',
                'link_insta',
                'link_x',
                'link_twitter',
                'partner_from',
            ]);
        });
    }
};
