<?php

namespace App\Jobs;

use App\Models\Server;
use App\Services\SshService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckSingleServerHealth implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private readonly Server $server) {}

    /**
     * Execute the job.
     */
    public function handle(SshService $sshService): void
    {
        $result = $sshService->testConnection($this->server);

        Log::info(
            "CheckSingleServerHealth [{$this->server->name}]: "
            . ($result['success'] ? 'متصل ✓' : 'غير متصل ✗ - ' . $result['error'])
        );
    }
}
