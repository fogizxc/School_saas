<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExtendedBrandingFieldsToSchoolsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->string('motto')->nullable()->after('name');
            $table->string('affiliation_code')->nullable()->after('code');
            $table->string('website')->nullable()->after('email');
            $table->string('theme_color')->default('#10223D')->after('logo');
            $table->string('favicon')->nullable()->after('theme_color');
            $table->string('principal_signature')->nullable()->after('favicon');
            $table->string('bursar_signature')->nullable()->after('principal_signature');
            $table->string('seal_stamp')->nullable()->after('bursar_signature');
            $table->unsignedTinyInteger('watermark_opacity')->default(6)->after('seal_stamp');
            $table->string('watermark_text')->nullable()->after('watermark_opacity');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'motto',
                'affiliation_code',
                'website',
                'theme_color',
                'favicon',
                'principal_signature',
                'bursar_signature',
                'seal_stamp',
                'watermark_opacity',
                'watermark_text',
            ]);
        });
    }
}
