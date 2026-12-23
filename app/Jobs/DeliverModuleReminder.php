<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
class DeliverModuleReminder implements ShouldQueue
{
 use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
 public $key;public $mail;public $tries=3;
 public function __construct($key,$mail){$this->key=$key;$this->mail=$mail;}
 public function handle(){app(\App\Services\ModuleReminderDelivery::class)->deliver($this->key,$this->mail);}
}
