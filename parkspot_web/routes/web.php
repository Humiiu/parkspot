<?php

use App\Http\Controllers\Web\AdminWebController;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\GuestWebController;
use App\Http\Controllers\Web\OwnerWebController;
use App\Http\Controllers\Web\PetugasWebController;
use Illuminate\Support\Facades\Route;

// ===================== HALAMAN LOGIN STAF (A0) =====================
Route::get('/', fn() => redirect()->route('login'));
Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthWebController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');

// ===================== ROLE 2: WEB MOBILE GUEST (TANPA LOGIN, ANTI-IDOR ?t=token) =====================
Route::prefix('guest/{idLokasi}/{idParkir}')->name('guest.')->group(function () {
    Route::get('/', [GuestWebController::class, 'showTicket'])->name('ticket');
    Route::get('/denah', [GuestWebController::class, 'showDenah'])->name('denah');
    Route::get('/qris', [GuestWebController::class, 'showQris'])->name('qris');
    Route::get('/qris/status', [GuestWebController::class, 'checkQrisStatus'])->name('qris.status');
    Route::post('/qris/simulate', [GuestWebController::class, 'simulateQrisSuccess'])->name('qris.simulate');
    Route::get('/paid', [GuestWebController::class, 'showPaid'])->name('paid');
});

// ===================== STRUK 58MM DUAL-ACTION (DIRECT PRINT IFRAME & DOMPDF) =====================
Route::get('/receipt/{type}/{idLokasi}/{idParkir}/print', [PetugasWebController::class, 'printReceipt'])
    ->middleware('parkspot.role:petugas,admin,owner')
    ->name('receipt.print');
Route::get('/receipt/{type}/{idLokasi}/{idParkir}/pdf', [PetugasWebController::class, 'downloadReceiptPdf'])
    ->name('receipt.pdf');

// ===================== ROLE 1: WEB PETUGAS POS (A1, A2a, A2b, A3, A4) =====================
Route::prefix('pos')->name('pos.')->middleware('parkspot.role:petugas')->group(function () {
    Route::get('/shift', [PetugasWebController::class, 'showOpenShift'])->name('shift');
    Route::get('/shift/status', [PetugasWebController::class, 'shiftStatus'])->name('shift.status');
    Route::post('/shift/open', [PetugasWebController::class, 'openShift'])->name('shift.open');

    Route::get('/gate-in', [PetugasWebController::class, 'showGateIn'])->name('gate_in');
    Route::post('/gate-in', [PetugasWebController::class, 'processGateIn'])->name('gate_in.post');

    Route::get('/gate-out', [PetugasWebController::class, 'showGateOut'])->name('gate_out');
    Route::post('/gate-out', [PetugasWebController::class, 'processGateOut'])->name('gate_out.post');

    Route::get('/history', [PetugasWebController::class, 'showHistory'])->name('history');

    Route::get('/close-shift', [PetugasWebController::class, 'showCloseShift'])->name('close_shift');
    Route::post('/close-shift', [PetugasWebController::class, 'closeShift'])->name('close_shift.post');

    Route::get('/denah', [PetugasWebController::class, 'showDenah'])->name('denah');
});

// ===================== ROLE 4: WEB ADMIN (D1, D2, D3, D4) =====================
Route::prefix('admin')->name('admin.')->middleware('parkspot.role:admin')->group(function () {
    Route::get('/denah', [AdminWebController::class, 'showDenah'])->name('denah');
    Route::get('/transactions', [AdminWebController::class, 'showTransactions'])->name('transactions');

    Route::get('/master', [AdminWebController::class, 'showMaster'])->name('master');
    Route::post('/master/lokasi', [AdminWebController::class, 'saveLokasi'])->name('master.lokasi');
    Route::post('/master/lokasi/{idLokasi}/toggle', [AdminWebController::class, 'toggleLokasi'])->name('master.lokasi.toggle');
    Route::post('/master/tarif', [AdminWebController::class, 'saveTarif'])->name('master.tarif');
    Route::post('/master/reset-plat', [AdminWebController::class, 'resetPlate'])->name('master.reset_plat');
    Route::post('/master/kendaraan', [AdminWebController::class, 'saveVehicle'])->name('master.kendaraan');
    Route::post('/master/kendaraan/delete', [AdminWebController::class, 'deleteVehicle'])->name('master.kendaraan.delete');
    Route::post('/master/area', [AdminWebController::class, 'createArea'])->name('master.area');
    Route::post('/master/area/{idArea}/update', [AdminWebController::class, 'updateArea'])->name('master.area.update');
    Route::post('/master/area/{idArea}/toggle', [AdminWebController::class, 'toggleArea'])->name('master.area.toggle');
    Route::post('/master/zona', [AdminWebController::class, 'createZona'])->name('master.zona');
    Route::post('/master/zona/{idZona}/update', [AdminWebController::class, 'updateZona'])->name('master.zona.update');
    Route::post('/master/zona/{idZona}/toggle', [AdminWebController::class, 'toggleZona'])->name('master.zona.toggle');
    Route::post('/master/user', [AdminWebController::class, 'saveUser'])->name('master.user');

    Route::get('/shift', [AdminWebController::class, 'showShift'])->name('shift');
    Route::post('/shift/jadwal', [AdminWebController::class, 'saveJadwal'])->name('shift.jadwal');
    Route::post('/shift/force-close', [AdminWebController::class, 'forceCloseShift'])->name('shift.force_close');

    Route::get('/logs', [AdminWebController::class, 'showLogs'])->name('logs');
});

// ===================== ROLE 5: WEB OWNER (E1, E2 — HANYA 2 MENU RESMI TABEL 3.2) =====================
Route::prefix('owner')->name('owner.')->middleware('parkspot.role:owner')->group(function () {
    Route::get('/rekap', [OwnerWebController::class, 'showRekap'])->name('rekap');
    Route::get('/rekap/pdf', [OwnerWebController::class, 'exportPdf'])->name('rekap.pdf');
    Route::get('/rekap/excel', [OwnerWebController::class, 'exportExcel'])->name('rekap.excel');
    Route::get('/transactions', [OwnerWebController::class, 'showTransactions'])->name('transactions');

    Route::get('/shift', [OwnerWebController::class, 'showShift'])->name('shift');
    Route::post('/shift/jadwal', [OwnerWebController::class, 'saveJadwal'])->name('shift.jadwal');
    Route::post('/shift/force-close', [OwnerWebController::class, 'forceCloseShift'])->name('shift.force_close');
});
