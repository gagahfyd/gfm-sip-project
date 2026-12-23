<?php

namespace Tests\Feature\Concerns;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Kuitansi;
use App\Models\Kontrak;
use App\Models\Pembayaran;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Klien;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

trait FinanceTestHelpers
{
    protected function userWithRole(UserRole $role): User
    {
        return User::factory()->withRole($role)->create(['status' => true]);
    }

    protected function validKontrak(
        string $totalHargaJual = '1100000.00',
        array $overrides = [],
        ?User $admin = null,
        array $transaksiOverrides = []
    ): Kontrak {
        $admin ??= $this->userWithRole(UserRole::ADMIN);
        $klien = Klien::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create(array_merge([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => $totalHargaJual,
        ], $transaksiOverrides));

        return Kontrak::factory()->create(array_merge([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ], $overrides));
    }

    protected function invoiceFor(Kontrak $kontrak, array $overrides = []): Invoice
    {
        $date = $overrides['tanggal_terbit'] ?? '2026-12-01';
        $year = substr((string) $date, 0, 4);
        $sequence = Invoice::query()->count() + 1;

        return Invoice::create(array_merge([
            'id_kontrak' => $kontrak->id_kontrak,
            'nomor_invoice' => 'GFM/INV/'.$year.'/'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'tanggal_terbit' => $date,
            'total_tagihan' => $kontrak->transaksi->total_harga_jual,
            'total_terbayar' => '0.00',
            'status_invoice' => 'belum_dibayar',
        ], $overrides));
    }

    protected function paymentFor(Invoice $invoice, string $amount = '400000.00', array $overrides = []): Pembayaran
    {
        return Pembayaran::create(array_merge([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-05',
            'jumlah_pembayaran' => $amount,
            'metode_pembayaran' => 'cash',
            'keterangan' => null,
        ], $overrides));
    }

    protected function receiptFor(Pembayaran $pembayaran, string $number): Kuitansi
    {
        return Kuitansi::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nomor_kuitansi' => $number,
            'tanggal_terbit' => '2026-12-05',
            'jumlah_pembayaran' => $pembayaran->jumlah_pembayaran,
        ]);
    }

    protected function paymentToken(User $admin, Invoice $invoice): string
    {
        $response = $this->actingAs($admin)->get(route('keuangan.pembayaran.create', $invoice));
        $response->assertOk();
        $this->withCookie(config('session.cookie'), (string) app('session')->getId());

        preg_match('/name="token_idempotensi" value="([^"]+)"/', $response->getContent(), $matches);

        $this->assertNotEmpty($matches[1] ?? null, 'Token idempotensi tidak ditemukan pada formulir.');

        return html_entity_decode($matches[1]);
    }

    protected function fakePaymentProof(string $name = 'bukti-pembayaran.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF"
        );
    }

    protected function submitPayment(
        User $admin,
        Invoice $invoice,
        string $token,
        array $overrides = []
    ): TestResponse {
        $payload = array_merge([
            'tanggal_pembayaran' => '2026-12-05',
            'jumlah_pembayaran' => '400000.00',
            'metode_pembayaran' => 'cash',
            'keterangan' => 'DP tahap 1',
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
            'token_idempotensi' => $token,
        ], $overrides);

        if (array_key_exists('file_bukti_pembayaran', $overrides) && $overrides['file_bukti_pembayaran'] === null) {
            unset($payload['file_bukti_pembayaran']);
        }

        return $this->actingAs($admin)->post(route('keuangan.pembayaran.store', $invoice), $payload);
    }
}