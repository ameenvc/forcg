<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CustomerSatisfactionNotifyUsers extends Mailable
{
    use Queueable, SerializesModels;

    public $data=array();

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject("[CS]".$this->data['survey_type']." Survey – ".$this->data['name']." – ".$this->data['product_service']." – Response Received")->markdown('emails.customer.notify');
    }
}
