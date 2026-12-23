<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

class VendorAutomationNotice extends Mailable
{
    use Queueable;

    public $notice;
    public $destination;

    public function __construct(string $notice, string $destination)
    {
        $this->notice = $notice;
        $this->destination = $destination;
    }

    public function build()
    {
        return $this->subject('Vendor workflow update')->markdown('emails.vendor.automation');
    }
}
