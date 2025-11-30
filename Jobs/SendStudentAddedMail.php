<?php

namespace App\Jobs;

use App\Models\AddStudent;
use App\Mail\StudentAddedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Mail;

class SendStudentAddedMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $student;

    public function __construct(AddStudent $student)
    {
        $this->student = $student;
    }

    public function handle()
    {
        Mail::to($this->student->email)->send(new StudentAddedMail($this->student));
    }
}

