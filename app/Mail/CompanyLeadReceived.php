<?php

namespace App\Mail;

use App\Models\CompanyLead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CompanyLeadReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CompanyLead $lead)
    {
    }

    public function build(): self
    {
        return $this->subject('Ny förfrågan via Företagskatalogen')
            ->view('emails.company-lead-received');
    }
}
