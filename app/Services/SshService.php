<?php

namespace App\Services;

use App\Models\Server;
use Illuminate\Support\Facades\Log;

class SshService
{
    /**
     * Test SSH connectivity to the given server.
     * Returns an array with keys: success (bool), output (string), error (string|null).
     */
    public function testConnection(Server $server): array
    {
        try {
            $password = $server->decrypted_password;
            $host     = escapeshellarg($server->hostname);
            $port     = (int) $server->ssh_port;
            $user     = escapeshellarg($server->ssh_username);

            $sshOptions = '-o StrictHostKeyChecking=no -o ConnectTimeout=5';
            $remoteCmd  = escapeshellarg('uname -a; uptime; free -h | head -2');

            if (!empty($password)) {
                $escaped = escapeshellarg($password);
                $cmd = "sshpass -p {$escaped} ssh {$sshOptions} -p {$port} {$user}@{$host} {$remoteCmd} 2>&1";
            } else {
                $cmd = "ssh {$sshOptions} -o BatchMode=yes -p {$port} {$user}@{$host} {$remoteCmd} 2>&1";
            }

            exec($cmd, $output, $returnCode);

            if ($returnCode === 0) {
                $server->update([
                    'status'            => 'online',
                    'last_seen'         => now(),
                    'connection_errors' => 0,
                    'last_error'        => null,
                    'last_checked_at'   => now(),
                    'os_info'           => $output[0] ?? null,
                ]);

                return [
                    'success' => true,
                    'output'  => implode("\n", $output),
                    'error'   => null,
                ];
            }

            throw new \RuntimeException(implode("\n", $output));
        } catch (\Exception $e) {
            $server->update([
                'status'            => 'offline',
                'connection_errors' => $server->connection_errors + 1,
                'last_error'        => $e->getMessage(),
                'last_error_at'     => now(),
                'last_checked_at'   => now(),
            ]);

            Log::warning("SshService: فشل الاتصال بـ [{$server->name}]: " . $e->getMessage());

            return [
                'success' => false,
                'output'  => '',
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Dispatch individual health-check jobs for every active server so they
     * run in parallel via the queue instead of blocking synchronously.
     * Returns the number of jobs dispatched.
     */
    public function dispatchHealthChecks(): int
    {
        $servers = Server::where('is_active', true)->get();

        foreach ($servers as $server) {
            \App\Jobs\CheckSingleServerHealth::dispatch($server);
        }

        return $servers->count();
    }
}
