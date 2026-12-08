<?php

use Illuminate\Support\Facades\Route;

Route::view('/kasir', 'kasir');
Route::view('/admin/pembayaran', 'admin-pembayaran')->name('admin.pembayaran');

Route::get('/', function () {
    return view('welcome');
});
