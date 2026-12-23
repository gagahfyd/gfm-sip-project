<?php

use App\Enums\UserRole;
use App\Http\Controllers\Administrasi\DetailPengadaanController;
use App\Http\Controllers\Administrasi\KlienController;
use App\Http\Controllers\Administrasi\KontrakController as AdministrasiKontrakController;
use App\Http\Controllers\Administrasi\PenggunaController;
use App\Http\Controllers\Administrasi\PenawaranVendorController;
use App\Http\Controllers\Administrasi\PenempatanSdmController;
use App\Http\Controllers\Administrasi\PksController;
use App\Http\Controllers\Administrasi\PurchaseOrderController;
use App\Http\Controllers\Administrasi\TenagaKerjaController;
use App\Http\Controllers\Administrasi\TindakLanjutController;
use App\Http\Controllers\Administrasi\TransaksiPengadaanController;
use App\Http\Controllers\Administrasi\VendorController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Direktur\KontrakController as DirekturKontrakController;
use App\Http\Controllers\Direktur\PksApprovalController as DirekturPksApprovalController;
use App\Http\Controllers\Keuangan\InvoiceController as KeuanganInvoiceController;
use App\Http\Controllers\Keuangan\InvoiceIssuanceController;
use App\Http\Controllers\Keuangan\KuitansiController as KeuanganKuitansiController;
use App\Http\Controllers\Keuangan\PembayaranController as KeuanganPembayaranController;
use App\Http\Controllers\Lapangan\PenerimaanBarangController as LapanganPenerimaanBarangController;
use App\Http\Controllers\Procurement\PurchaseOrderReadController;
use App\Http\Controllers\Receiving\PenerimaanBarangReadController;
use App\Http\Controllers\Workforce\PenempatanSdmReadController;
use App\Http\Controllers\Workforce\PksReadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user === null) {
        return redirect()->route('login');
    }

    return redirect()->route($user->homeRouteName());
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/administrasi', [DashboardController::class, 'administrasi'])
        ->middleware('role:'.UserRole::ADMIN->value)
        ->name('administrasi.index');

    Route::middleware('role:'.UserRole::ADMIN->value)
        ->prefix('administrasi')
        ->name('administrasi.')
        ->group(function (): void {
            Route::resource('klien', KlienController::class);
            Route::resource('vendor', VendorController::class);
            Route::resource('tenaga-kerja', TenagaKerjaController::class);
            Route::resource('transaksi-pengadaan', TransaksiPengadaanController::class);
 Route::resource('transaksi-pengadaan.detail-pengadaan', DetailPengadaanController::class)
     ->except(['index']);
 Route::resource('transaksi-pengadaan.detail-pengadaan.penawaran-vendor', PenawaranVendorController::class)
        ->except(['index', 'show']);
    Route::patch('transaksi-pengadaan/{transaksi_pengadaan}/detail-pengadaan/{detail_pengadaan}/penawaran-vendor/{penawaran_vendor}/pilih', [PenawaranVendorController::class, 'pilih'])
        ->name('transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih');
    Route::get('transaksi-pengadaan/{transaksiPengadaan}/kontrak/create', [AdministrasiKontrakController::class, 'create'])
    ->name('kontrak.create');
    Route::post('transaksi-pengadaan/{transaksiPengadaan}/kontrak', [AdministrasiKontrakController::class, 'store'])
    ->name('kontrak.store');
    Route::get('kontrak', [AdministrasiKontrakController::class, 'index'])
    ->name('kontrak.index');
    Route::get('kontrak/{kontrak}', [AdministrasiKontrakController::class, 'show'])
    ->name('kontrak.show');
    Route::post('kontrak/{kontrak}/ajukan', [AdministrasiKontrakController::class, 'ajukan'])
    ->name('kontrak.ajukan');
    Route::post('kontrak/{kontrak}/unggah', [AdministrasiKontrakController::class, 'unggah'])
    ->name('kontrak.unggah');
    Route::get('kontrak/{kontrak}/dokumen', [AdministrasiKontrakController::class, 'dokumen'])
    ->name('kontrak.dokumen');
    Route::get('kontrak/{kontrak}/pdf', [AdministrasiKontrakController::class, 'pdf'])
    ->name('kontrak.pdf');
    Route::get('purchase-order/create', [PurchaseOrderController::class, 'create'])
        ->name('purchase-order.create');
    Route::post('transaksi-pengadaan/{transaksiPengadaan}/purchase-order', [PurchaseOrderController::class, 'store'])
        ->name('purchase-order.store');
    Route::post('ketidaksesuaian/{ketidaksesuaian}/tindak-lanjut', [TindakLanjutController::class, 'store'])
        ->name('tindak-lanjut.store');
    Route::patch('tindak-lanjut/{tindakLanjut}/status', [TindakLanjutController::class, 'updateStatus'])
        ->name('tindak-lanjut.update-status');
    Route::patch('ketidaksesuaian/{ketidaksesuaian}/selesai', [TindakLanjutController::class, 'completeDiscrepancy'])
        ->name('ketidaksesuaian.selesai');
    Route::get('pks/create', [PksController::class, 'create'])
        ->name('pks.create');
    Route::post('transaksi-pengadaan/{transaksiPengadaan}/pks', [PksController::class, 'store'])
        ->name('pks.store');
    Route::post('transaksi-pengadaan/{transaksiPengadaan}/pks/bulk', [PksController::class, 'storeBulk'])
        ->name('pks.store-bulk');
    Route::get('pks/{pks}/edit', [PksController::class, 'edit'])
        ->name('pks.edit');
    Route::patch('pks/{pks}', [PksController::class, 'update'])
        ->name('pks.update');
    Route::delete('pks/{pks}', [PksController::class, 'destroy'])
        ->name('pks.destroy');
    Route::patch('pks/{pks}/menunggu-tanda-tangan', [PksController::class, 'markWaitingSignature'])
        ->name('pks.menunggu-tanda-tangan');
    Route::post('pks/{pks}/ajukan', [PksController::class, 'submitForApproval'])
        ->name('pks.ajukan');
    Route::post('pks/{pks}/unggah', [PksController::class, 'uploadSignedDocument'])
        ->name('pks.unggah');
    Route::get('penempatan-sdm/create', [PenempatanSdmController::class, 'create'])
        ->name('penempatan-sdm.create');
    Route::post('pks/{pks}/penempatan-sdm', [PenempatanSdmController::class, 'store'])
        ->name('penempatan-sdm.store');
    Route::patch('penempatan-sdm/{penempatanSdm}/aktifkan', [PenempatanSdmController::class, 'activate'])
        ->name('penempatan-sdm.aktifkan');
    Route::patch('penempatan-sdm/{penempatanSdm}/selesai', [PenempatanSdmController::class, 'complete'])
        ->name('penempatan-sdm.selesai');
    Route::resource('pengguna', PenggunaController::class);
            Route::patch('pengguna/{pengguna}/toggle-status', [PenggunaController::class, 'toggleStatus'])
                ->name('pengguna.toggle-status');
            Route::patch('pengguna/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])
                ->name('pengguna.reset-password');
        });

    Route::middleware('role:'.UserRole::ADMIN->value.','.UserRole::DIREKTUR->value.','.UserRole::PENERIMA_LAPANGAN->value)
        ->prefix('purchase-order')
        ->name('purchase-order.')
        ->group(function (): void {
            Route::get('/', [PurchaseOrderReadController::class, 'index'])->name('index');
            Route::get('/{purchaseOrder}', [PurchaseOrderReadController::class, 'show'])->name('show');
            Route::get('/{purchaseOrder}/pdf', [PurchaseOrderReadController::class, 'pdf'])->name('pdf');
        });

    Route::middleware('role:'.UserRole::ADMIN->value.','.UserRole::DIREKTUR->value.','.UserRole::PENERIMA_LAPANGAN->value)
        ->group(function (): void {
            Route::get('penerimaan-barang', [PenerimaanBarangReadController::class, 'index'])->name('penerimaan-barang.index');
            Route::get('penerimaan-barang/{penerimaanBarang}', [PenerimaanBarangReadController::class, 'show'])->name('penerimaan-barang.show');
            Route::get('ketidaksesuaian', [PenerimaanBarangReadController::class, 'indexDiscrepancies'])->name('ketidaksesuaian.index');
            Route::get('ketidaksesuaian/{ketidaksesuaian}', [PenerimaanBarangReadController::class, 'showDiscrepancy'])->name('ketidaksesuaian.show');
        });

    Route::middleware('role:'.UserRole::ADMIN->value.','.UserRole::DIREKTUR->value)
        ->group(function (): void {
            Route::get('pks', [PksReadController::class, 'index'])->name('pks.index');
            Route::get('pks/{pks}', [PksReadController::class, 'show'])->name('pks.show');
            Route::get('pks/{pks}/dokumen', [PksReadController::class, 'dokumen'])->name('pks.dokumen');
            Route::get('pks/{pks}/pdf/draft', [PksReadController::class, 'draftPdf'])->name('pks.pdf.draft');
            Route::get('pks/{pks}/pdf/disetujui', [PksReadController::class, 'approvedPdf'])->name('pks.pdf.disetujui');
            Route::get('penempatan-sdm', [PenempatanSdmReadController::class, 'index'])->name('penempatan-sdm.index');
            Route::get('penempatan-sdm/{penempatanSdm}', [PenempatanSdmReadController::class, 'show'])->name('penempatan-sdm.show');
        });

    Route::middleware('role:'.UserRole::ADMIN->value.','.UserRole::DIREKTUR->value)
        ->prefix('keuangan')
        ->name('keuangan.')
        ->group(function (): void {
            Route::get('invoice', [KeuanganInvoiceController::class, 'index'])->name('invoice.index');
            Route::get('invoice/{invoice}', [KeuanganInvoiceController::class, 'show'])->name('invoice.show');
            Route::get('invoice/{invoice}/pdf', [KeuanganInvoiceController::class, 'pdf'])->name('invoice.pdf');
            Route::get('kuitansi', [KeuanganKuitansiController::class, 'index'])->name('kuitansi.index');
            Route::get('kuitansi/{kuitansi}', [KeuanganKuitansiController::class, 'show'])->name('kuitansi.show');
            Route::get('kuitansi/{kuitansi}/pdf', [KeuanganKuitansiController::class, 'pdf'])->name('kuitansi.pdf');
            Route::get('pembayaran/{pembayaran}/bukti', [KeuanganPembayaranController::class, 'bukti'])->name('pembayaran.bukti');
        });

    Route::middleware('role:'.UserRole::ADMIN->value)
        ->prefix('keuangan')
        ->name('keuangan.')
        ->group(function (): void {
            Route::post('kontrak/{kontrak}/invoice', [InvoiceIssuanceController::class, 'store'])->name('invoice.store');
            Route::get('invoice/{invoice}/pembayaran/create', [KeuanganPembayaranController::class, 'create'])->name('pembayaran.create');
            Route::post('invoice/{invoice}/pembayaran', [KeuanganPembayaranController::class, 'store'])->name('pembayaran.store');
            Route::post('pembayaran/{pembayaran}/bukti', [KeuanganPembayaranController::class, 'unggahBukti'])->name('pembayaran.bukti.store');
        });

    Route::get('/direktur', [DashboardController::class, 'direktur'])
        ->middleware('role:'.UserRole::DIREKTUR->value)
        ->name('direktur.index');

Route::get('/direktur/transaksi-pengadaan/{transaksiPengadaan}', [TransaksiPengadaanController::class, 'show'])
 ->middleware('role:'.UserRole::DIREKTUR->value)
 ->name('direktur.transaksi-pengadaan.show');

Route::get('/direktur/transaksi-pengadaan/{transaksiPengadaan}/detail-pengadaan/{detailPengadaan}', [DetailPengadaanController::class, 'show'])
 ->middleware('role:'.UserRole::DIREKTUR->value)
 ->name('direktur.transaksi-pengadaan.detail-pengadaan.show');

Route::get('/direktur/kontrak', [DirekturKontrakController::class, 'index'])
->middleware('role:'.UserRole::DIREKTUR->value)
->name('direktur.kontrak.index');

Route::get('/direktur/kontrak/{kontrak}', [DirekturKontrakController::class, 'show'])
->middleware('role:'.UserRole::DIREKTUR->value)
->name('direktur.kontrak.show');

Route::post('/direktur/kontrak/{kontrak}/setujui', [DirekturKontrakController::class, 'setujui'])
->middleware('role:'.UserRole::DIREKTUR->value)
->name('direktur.kontrak.setujui');

Route::post('/direktur/kontrak/{kontrak}/tolak', [DirekturKontrakController::class, 'tolak'])
->middleware('role:'.UserRole::DIREKTUR->value)
->name('direktur.kontrak.tolak');

Route::get('/direktur/kontrak/{kontrak}/dokumen', [DirekturKontrakController::class, 'dokumen'])
->middleware('role:'.UserRole::DIREKTUR->value)
->name('direktur.kontrak.dokumen');

Route::get('/direktur/kontrak/{kontrak}/pdf', [DirekturKontrakController::class, 'pdf'])
->middleware('role:'.UserRole::DIREKTUR->value)
->name('direktur.kontrak.pdf');

Route::post('/direktur/pks/{pks}/setujui', [DirekturPksApprovalController::class, 'approve'])
->middleware('role:'.UserRole::DIREKTUR->value)
->name('direktur.pks.setujui');

Route::post('/direktur/pks/{pks}/tolak', [DirekturPksApprovalController::class, 'reject'])
->middleware('role:'.UserRole::DIREKTUR->value)
->name('direktur.pks.tolak');

    Route::get('/lapangan', [DashboardController::class, 'lapangan'])
        ->middleware('role:'.UserRole::PENERIMA_LAPANGAN->value)
        ->name('lapangan.index');

    Route::middleware('role:'.UserRole::PENERIMA_LAPANGAN->value)
        ->prefix('lapangan')
        ->name('lapangan.')
        ->group(function (): void {
            Route::get('purchase-order/{purchaseOrder}/penerimaan/create', [LapanganPenerimaanBarangController::class, 'create'])
                ->name('penerimaan.create');
            Route::post('purchase-order/{purchaseOrder}/penerimaan', [LapanganPenerimaanBarangController::class, 'store'])
                ->name('penerimaan.store');
        });

});