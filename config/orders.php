<?php

return [

    /*
    | Tanggal bisnis yang dipakai untuk penomoran pesanan harian.
    | Nomor kembali ke 1 pada pergantian hari menurut zona waktu ini.
    */
    'daily_number_timezone' => env('ORDERS_DAILY_TIMEZONE', 'Asia/Jakarta'),

];
