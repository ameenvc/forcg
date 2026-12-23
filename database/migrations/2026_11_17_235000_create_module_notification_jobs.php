<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateModuleNotificationJobs extends Migration
{
    public function up(){Schema::create('module_notification_jobs',function(Blueprint $table){$table->bigIncrements('id');$table->string('queue')->index();$table->longText('payload');$table->unsignedTinyInteger('attempts');$table->unsignedInteger('reserved_at')->nullable();$table->unsignedInteger('available_at');$table->unsignedInteger('created_at');});}
    public function down(){if(\Illuminate\Support\Facades\DB::table('module_notification_jobs')->exists())throw new \RuntimeException('Deliver or reconcile queued notifications before rollback.');Schema::dropIfExists('module_notification_jobs');}
}
