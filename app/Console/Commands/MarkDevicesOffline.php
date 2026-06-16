<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MarkDevicesOffline extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'devices:offline';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark devices as OFFLINE when they have missed the heartbeat threshold (default 60 seconds).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Define the heartbeat timeout (seconds). Adjustable if needed.
        $threshold = Carbon::now()->subSeconds(60);

        // Bulk update – only devices that are currently online and older than threshold.
        $affected = Device::where('status', 'online')
            ->where('last_seen_at', '<', $threshold)
            ->update(['status' => 'offline']);

        $this->info("Marked {$affected} device(s) as offline.");
        Log::info("MarkDevicesOffline executed – {$affected} devices set to offline.");

        return 0; // success exit code
    }
}
?>
