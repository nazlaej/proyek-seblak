<?php

use Illuminate\Support\Facades\Route;

Route::view('/kasir', 'kasir');

Route::get('/', function () {
    return view('welcome');
});
