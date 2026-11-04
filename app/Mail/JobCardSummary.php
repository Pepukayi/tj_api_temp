<?php

namespace App\Mail;

use App\Models\JobCard;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class JobCardSummary extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public JobCard $jobCard) {}

    public function build()
    {
        $this->jobCard->loadMissing(['customer', 'technicianUser', 'lines.product', 'labour']);

        return $this->subject('Job card '.$this->jobCard->code)
            ->view('emails.job_card', ['job' => $this->jobCard]);
    }
}
