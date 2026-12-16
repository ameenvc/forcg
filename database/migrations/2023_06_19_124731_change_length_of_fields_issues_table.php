<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeLengthOfFieldsIssuesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->string('issueid', 20)->nullable()->change();
            $table->string('category', 20)->change();
            $table->string('type', 20)->change();
            $table->string('department', 50)->change();
            $table->string('title', 191)->change();
            $table->string('file', 1000)->nullable()->change();
            $table->text('action_file')->nullable()->change();
            $table->longText('observation')->nullable()->change();
            $table->longText('agreedaction')->nullable()->change();
            $table->longText('rootcause')->nullable()->change();
            $table->longText('correctiveaction')->nullable()->change();
            $table->longText('correction')->nullable()->change();
            $table->string('status', 50)->default('NULL')->change();
            $table->string('postedby', 191)->nullable()->change();
            $table->string('responsibility', 191)->nullable()->change();
            $table->string('processstage', 250)->default('Under Review')->change();
            $table->string('approvement', 191)->nullable()->change();
            $table->string('impl_status', 500)->default('Not Started-0%')->nullable()->change();
            $table->string('remarks', 1000)->nullable()->change();
            $table->string('action_remarks', 1000)->nullable()->change();
            $table->string('active', 20)->default('yes')->change();
            $table->string('approvedby', 250)->nullable()->change();
            $table->string('closedby', 250)->nullable()->change();
            $table->string('frequency', 250)->nullable()->change();
            $table->string('notification', 2000)->nullable()->change();

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->string('issueid', 255)->change();
            $table->string('category', 255)->change();
            $table->string('type', 255)->change();
            $table->string('department', 255)->change();
            $table->string('title', 255)->change();
            $table->string('file', 255)->change();
            $table->string('action_file', 255)->change();
            $table->string('observation', 255)->change();
            $table->string('agreedaction', 255)->change();
            $table->string('rootcause', 255)->change();
            $table->string('correctiveaction', 255)->change();
            $table->string('correction', 255)->change();
            $table->string('status', 255)->change();
            $table->string('postedby', 255)->change();
            $table->string('responsibility', 255)->change();
            $table->string('processstage', 255)->change();
            $table->string('approvement', 255)->change();
            $table->string('impl_status', 255)->change();
            $table->string('remarks', 255)->change();
            $table->string('action_remarks', 255)->change();
            $table->string('active', 255)->change();
            $table->string('approvedby', 255)->change();
            $table->string('closedby', 255)->change();
            $table->string('frequency', 255)->change();
            $table->string('notification', 255)->change();


        });
    }
}
