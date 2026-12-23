<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Middleware\EnsureUserHasRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Models\Vendor;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class CrossModuleAuthorizationTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    public function test_kernel_middleware_priority_places_auth_before_role_and_role_before_bindings(): void
    {
        $priority = app(Kernel::class)->getMiddlewarePriority();

        $authIndex = array_search(AuthenticatesRequests::class, $priority, true);
        $roleIndex = array_search(EnsureUserHasRole::class, $priority, true);
        $bindingsIndex = array_search(SubstituteBindings::class, $priority, true);

        $this->assertIsInt($authIndex);
        $this->assertIsInt($roleIndex);
        $this->assertIsInt($bindingsIndex);
        $this->assertLessThan($roleIndex, $authIndex);
        $this->assertLessThan($bindingsIndex, $roleIndex);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<int|string, int>, 3: array<int, string>, 4: array<int, string>}>
     */
    public static function nonexistentResourceMatrix(): array
    {
        return [
            'klien.show' => ['GET', 'administrasi.klien.show', ['klien' => 999999], ['admin'], ['direktur', 'lapangan']],
            'klien.edit' => ['GET', 'administrasi.klien.edit', ['klien' => 999999], ['admin'], ['direktur', 'lapangan']],
            'klien.update' => ['PUT', 'administrasi.klien.update', ['klien' => 999999], ['admin'], ['direktur', 'lapangan']],
            'klien.destroy' => ['DELETE', 'administrasi.klien.destroy', ['klien' => 999999], ['admin'], ['direktur', 'lapangan']],

            'vendor.show' => ['GET', 'administrasi.vendor.show', ['vendor' => 999999], ['admin'], ['direktur', 'lapangan']],
            'vendor.edit' => ['GET', 'administrasi.vendor.edit', ['vendor' => 999999], ['admin'], ['direktur', 'lapangan']],
            'vendor.update' => ['PUT', 'administrasi.vendor.update', ['vendor' => 999999], ['admin'], ['direktur', 'lapangan']],
            'vendor.destroy' => ['DELETE', 'administrasi.vendor.destroy', ['vendor' => 999999], ['admin'], ['direktur', 'lapangan']],

            'tenaga_kerja.show' => ['GET', 'administrasi.tenaga-kerja.show', ['tenaga_kerja' => 999999], ['admin'], ['direktur', 'lapangan']],
            'tenaga_kerja.update' => ['PUT', 'administrasi.tenaga-kerja.update', ['tenaga_kerja' => 999999], ['admin'], ['direktur', 'lapangan']],
            'tenaga_kerja.destroy' => ['DELETE', 'administrasi.tenaga-kerja.destroy', ['tenaga_kerja' => 999999], ['admin'], ['direktur', 'lapangan']],

            'pengguna.show' => ['GET', 'administrasi.pengguna.show', ['pengguna' => 999999], ['admin'], ['direktur', 'lapangan']],
            'pengguna.toggle_status' => ['PATCH', 'administrasi.pengguna.toggle-status', ['pengguna' => 999999], ['admin'], ['direktur', 'lapangan']],
            'pengguna.reset_password' => ['PATCH', 'administrasi.pengguna.reset-password', ['pengguna' => 999999], ['admin'], ['direktur', 'lapangan']],
            'pengguna.destroy' => ['DELETE', 'administrasi.pengguna.destroy', ['pengguna' => 999999], ['admin'], ['direktur', 'lapangan']],

            'admin.transaksi.show' => ['GET', 'administrasi.transaksi-pengadaan.show', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.transaksi.edit' => ['GET', 'administrasi.transaksi-pengadaan.edit', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.transaksi.update' => ['PUT', 'administrasi.transaksi-pengadaan.update', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.transaksi.destroy' => ['DELETE', 'administrasi.transaksi-pengadaan.destroy', [999999], ['admin'], ['direktur', 'lapangan']],
            'direktur.transaksi.show' => ['GET', 'direktur.transaksi-pengadaan.show', [999999], ['direktur'], ['admin', 'lapangan']],

            'admin.detail.create' => ['GET', 'administrasi.transaksi-pengadaan.detail-pengadaan.create', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.detail.show' => ['GET', 'administrasi.transaksi-pengadaan.detail-pengadaan.show', [999999, 999999], ['admin'], ['direktur', 'lapangan']],
            'admin.detail.update' => ['PUT', 'administrasi.transaksi-pengadaan.detail-pengadaan.update', [999999, 999999], ['admin'], ['direktur', 'lapangan']],
            'admin.detail.destroy' => ['DELETE', 'administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [999999, 999999], ['admin'], ['direktur', 'lapangan']],
            'direktur.detail.show' => ['GET', 'direktur.transaksi-pengadaan.detail-pengadaan.show', [999999, 999999], ['direktur'], ['admin', 'lapangan']],

            'penawaran.create' => ['GET', 'administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [999999, 999999], ['admin'], ['direktur', 'lapangan']],
            'penawaran.edit' => ['GET', 'administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [999999, 999999, 999999], ['admin'], ['direktur', 'lapangan']],
            'penawaran.update' => ['PUT', 'administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [999999, 999999, 999999], ['admin'], ['direktur', 'lapangan']],
            'penawaran.destroy' => ['DELETE', 'administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.destroy', [999999, 999999, 999999], ['admin'], ['direktur', 'lapangan']],
            'penawaran.pilih' => ['PATCH', 'administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [999999, 999999, 999999], ['admin'], ['direktur', 'lapangan']],

            'admin.kontrak.create' => ['GET', 'administrasi.kontrak.create', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.kontrak.store' => ['POST', 'administrasi.kontrak.store', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.kontrak.show' => ['GET', 'administrasi.kontrak.show', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.kontrak.ajukan' => ['POST', 'administrasi.kontrak.ajukan', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.kontrak.unggah' => ['POST', 'administrasi.kontrak.unggah', [999999], ['admin'], ['direktur', 'lapangan']],
            'admin.kontrak.dokumen' => ['GET', 'administrasi.kontrak.dokumen', [999999], ['admin'], ['direktur', 'lapangan']],

            'direktur.kontrak.show' => ['GET', 'direktur.kontrak.show', [999999], ['direktur'], ['admin', 'lapangan']],
            'direktur.kontrak.setujui' => ['POST', 'direktur.kontrak.setujui', [999999], ['direktur'], ['admin', 'lapangan']],
            'direktur.kontrak.tolak' => ['POST', 'direktur.kontrak.tolak', [999999], ['direktur'], ['admin', 'lapangan']],
            'direktur.kontrak.dokumen' => ['GET', 'direktur.kontrak.dokumen', [999999], ['direktur'], ['admin', 'lapangan']],

            'keuangan.invoice.show' => ['GET', 'keuangan.invoice.show', [999999], ['admin', 'direktur'], ['lapangan']],
            'keuangan.invoice.store' => ['POST', 'keuangan.invoice.store', [999999], ['admin'], ['direktur', 'lapangan']],
            'keuangan.pembayaran.create' => ['GET', 'keuangan.pembayaran.create', [999999], ['admin'], ['direktur', 'lapangan']],
            'keuangan.pembayaran.store' => ['POST', 'keuangan.pembayaran.store', [999999], ['admin'], ['direktur', 'lapangan']],
            'keuangan.pembayaran.bukti' => ['GET', 'keuangan.pembayaran.bukti', [999999], ['admin', 'direktur'], ['lapangan']],
            'keuangan.pembayaran.bukti.store' => ['POST', 'keuangan.pembayaran.bukti.store', [999999], ['admin'], ['direktur', 'lapangan']],
            'keuangan.kuitansi.show' => ['GET', 'keuangan.kuitansi.show', [999999], ['admin', 'direktur'], ['lapangan']],
        ];
    }

    #[DataProvider('nonexistentResourceMatrix')]
    public function test_unauthorized_roles_receive_403_before_binding_404_across_all_protected_modules(
        string $method,
        string $routeName,
        array $params,
        array $allowedRoleKeys,
        array $forbiddenRoleKeys
    ): void {
        $this->assertTrue(Route::has($routeName), "Route {$routeName} harus terdaftar.");

        $users = [
            'admin' => $this->userWithRole(UserRole::ADMIN),
            'direktur' => $this->userWithRole(UserRole::DIREKTUR),
            'lapangan' => $this->userWithRole(UserRole::PENERIMA_LAPANGAN),
        ];

        $url = route($routeName, $params);

        $this->call($method, $url)->assertRedirect(route('login'));

        foreach ($forbiddenRoleKeys as $roleKey) {
            $this->actingAs($users[$roleKey])
                ->call($method, $url)
                ->assertForbidden();
        }

        foreach ($allowedRoleKeys as $roleKey) {
            $this->actingAs($users[$roleKey])
                ->call($method, $url)
                ->assertNotFound();
        }
    }

    public function test_public_and_valid_authorized_routes_behave_without_regression(): void
    {
        Storage::fake('local');

        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $field = $this->userWithRole(UserRole::PENERIMA_LAPANGAN);

        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
        $this->actingAs($field)->get('/')->assertRedirect(route('lapangan.index'));
        $this->actingAs($field)->get(route('lapangan.index'))->assertOk();

        $klien = Klien::factory()->create();
        $vendor = Vendor::factory()->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => '1200000.00',
        ]);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);
        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '1000000.00',
            'jumlah_ditawarkan' => $detail->jumlah,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);
        $kontrak = Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_pengguna' => $director->id_pengguna,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-02',
        ]);
        $invoice = $this->invoiceFor($kontrak);
        Storage::disk('local')->put('bukti-pembayaran/valid.pdf', '%PDF-1.4 valid');
        $payment = $this->paymentFor($invoice, '1200000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/valid.pdf',
        ]);
        $receipt = $this->receiptFor($payment, 'GFM/KWT/2026/001');

        $this->actingAs($admin)->get(route('administrasi.klien.show', $klien))->assertOk();
        $this->actingAs($admin)->get(route('administrasi.vendor.show', $vendor))->assertOk();
        $this->actingAs($admin)->get(route('administrasi.transaksi-pengadaan.show', $transaksi))->assertOk();
        $this->actingAs($admin)->get(route('administrasi.kontrak.show', $kontrak))->assertOk();
        $this->actingAs($admin)->get(route('keuangan.invoice.show', $invoice))->assertOk();
        $this->actingAs($admin)->get(route('keuangan.kuitansi.show', $receipt))->assertOk();
        $this->actingAs($admin)->get(route('keuangan.pembayaran.bukti', $payment))->assertOk();

        $this->actingAs($director)->get(route('direktur.transaksi-pengadaan.show', $transaksi))->assertOk();
        $this->actingAs($director)->get(route('direktur.kontrak.show', $kontrak))->assertOk();
        $this->actingAs($director)->get(route('keuangan.invoice.show', $invoice))->assertOk();
        $this->actingAs($director)->get(route('keuangan.kuitansi.show', $receipt))->assertOk();
        $this->actingAs($director)->get(route('keuangan.pembayaran.bukti', $payment))->assertOk();
        $this->actingAs($director)->get(route('administrasi.transaksi-pengadaan.show', $transaksi))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.invoice.show', $invoice))->assertForbidden();
    }
}
