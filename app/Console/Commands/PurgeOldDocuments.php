<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\PassengerDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeOldDocuments extends Command
{
    protected $signature = 'yatra:purge-personal-data {--dry-run}';

    protected $description = 'Retention policy: delete identity documents and encrypted Aadhaar numbers N days after the Yatra return date (Settings > retention_days).';

    public function handle(): int
    {
        $cutoff = now()->parse(setting('return_date'))->addDays((int) setting('retention_days', 180));
        if (now()->lt($cutoff)) {
            $this->info('Retention period not over yet (cutoff '.$cutoff->toDateString().').');

            return self::SUCCESS;
        }
        $docs = PassengerDocument::all();
        $this->info($docs->count().' document(s) and '.Booking::withTrashed()->whereNotNull('aadhaar_number_encrypted')->count().' stored identity number(s) due.');
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }
        foreach ($docs as $d) {
            Storage::disk('local')->delete($d->private_file_path);
            $d->delete();
        }
        Booking::withTrashed()->whereNotNull('aadhaar_number_encrypted')->update(['aadhaar_number_encrypted' => null]);
        AuditLog::record('retention.purged', null, ['documents' => $docs->count()]);
        $this->info('Purged.');

        return self::SUCCESS;
    }
}
