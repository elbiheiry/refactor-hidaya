<?php

namespace Modules\Notification\Jobs;

use Modules\Notification\Lib\PushNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifiactionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(public $request)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $message = ['title' => $this->request['title'], 'description' => $this->request['message']];
        PushNotification::adminNotifyAll($message, '', 'ADMIN_BULK');
    }
}
