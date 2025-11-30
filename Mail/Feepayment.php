<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class Feepayment extends Mailable
{
    use Queueable, SerializesModels;

    public $feedetails; // ✅ This MUST be public

    public function __construct($feedetails)
    {
        $this->feedetails = $feedetails;
    }

    public function build()
    {
        return $this->subject('Payment Successful')
                    ->view('emails.fee_paid');
    }
}
