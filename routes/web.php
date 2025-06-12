<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReceiptsController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::post('/get-receipts', [ReceiptsController::class, 'get'])->name('get-receipts');
Route::post('/get-receipt', [ReceiptsController::class, 'getData'])->name('get-receipt');
Route::get('/del-receipt/{id}', [ReceiptsController::class, 'delReceipt'])->name('delReceipt');
Route::get('/delReceiptItem/{id}', [ReceiptsController::class, 'delReceiptItem'])->name('delReceiptItem');
Route::post('/import-csv', [ReceiptsController::class, 'import']);
Route::get('/add-receipt', [ReceiptsController::class, 'add'])->name('add-receipt');
Route::get('/receipt/{id}', [ReceiptsController::class, 'edit'])->name('edit-receipt');
Route::match(['get', 'post'],'/save-receipt', [ReceiptsController::class, 'save'])->name('save-receipt');
Route::match(['get', 'post'],'/save-receipt/sendMoyNalog', [ReceiptsController::class, 'send'])->name('send-receipt');
