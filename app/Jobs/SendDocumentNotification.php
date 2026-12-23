<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendDocumentNotification implements ShouldQueue
{
    use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
    public $recipients;public $mail;public $tries=3;public $backoff=60;public $timeout=60;
    public function __construct($recipients,\Illuminate\Mail\Mailable $mail){$this->recipients=$recipients;$this->mail=$mail;}
    public function handle(){Mail::to($this->recipients)->send($this->mail);}
}
