<?php
namespace App\Mail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
class ObjectiveResultDue extends Mailable
{
 use Queueable,SerializesModels;
 public $details;
 public function __construct(array $details){$this->details=$details;}
 public function build(){return $this->subject('Objective reporting reminder')->markdown('emails.objective-result-due');}
}
