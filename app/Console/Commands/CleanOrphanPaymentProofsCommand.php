<?php

namespace App\Console\Commands;

use App\Services\Finance\PaymentProofOrphanCleaner;
use Illuminate\Console\Command;

class CleanOrphanPaymentProofsCommand extends Command
{
    protected $signature = 'keuangan:clean-orphan-payment-proofs
        {--delete : Hapus file bukti pembayaran yatim yang sudah melewati masa tunggu}
        {--hours=24 : Masa tunggu minimal dalam jam (minimal 24 jam)}';

    protected $description = 'Deteksi dan bersihkan file bukti pembayaran yatim pada private storage (default dry-run).';

    public function handle(PaymentProofOrphanCleaner $cleaner): int
    {
        $rawHours = $this->option('hours');

        if (! is_numeric($rawHours) || (string) (int) $rawHours !== trim((string) $rawHours)) {
            $this->error('Opsi --hours harus berupa bilangan bulat.');

            return self::FAILURE;
        }

        $hours = (int) $rawHours;

        if ($hours < PaymentProofOrphanCleaner::MIN_GRACE_HOURS) {
            $this->error('Opsi --hours minimal '.PaymentProofOrphanCleaner::MIN_GRACE_HOURS.' jam.');

            return self::FAILURE;
        }

        $delete = (bool) $this->option('delete');
        $result = $cleaner->run($delete, $hours);

        $this->line('Mode: '.($delete ? 'DELETE' : 'DRY-RUN'));
        $this->line('Masa tunggu: '.$result['grace_hours'].' jam');
        $this->line('File diperiksa: '.$result['scanned']);
        $this->line('File masih direferensikan: '.$result['referenced']);
        $this->line('File yatim: '.$result['orphans']);
        $this->line('File memenuhi masa tunggu: '.$result['eligible']);
        $this->line('File dihapus: '.$result['deleted']);
        $this->line('File gagal dihapus: '.$result['failed']);

        if ($result['aborted']) {
            $this->error((string) ($result['abort_reason'] ?: 'Proses pembersihan dihentikan.'));

            return self::FAILURE;
        }

        if (! $delete && $result['eligible'] > 0) {
            $this->info('Jalankan ulang dengan --delete untuk menghapus file yatim yang memenuhi masa tunggu.');
        }

        return self::SUCCESS;
    }
}
