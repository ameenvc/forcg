<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RequestEvaluation extends Mailable
{
    use Queueable, SerializesModels;

    public $data = array();

    public $subject = 'Request for Vendor Evaluation';

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
        if (!empty($data['reminder'])) $this->subject = 'Reminder: Vendor evaluation pending';
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->markdown('emails.vendor.requestevaluation');
    }
}
