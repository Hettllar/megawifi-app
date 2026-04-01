<?php

namespace App\Jobs;

use App\Services\SshService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckServersHealth implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     */
    public function handle(SshService $sshService): void
    {
        Log::info('CheckServersHealth: جدولة فحص حالة السيرفرات');

        $dispatched = $sshService->dispatchHealthChecks();

        Log::info("CheckServersHealth: تم إرسال {$dispatched} مهمة فحص للطابور");
    }
}
