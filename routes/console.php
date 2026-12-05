<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes (Perintah Artisan Berbasis Closure)
|--------------------------------------------------------------------------
| Mendefinisikan perintah Artisan ringan berbasis closure serta jadwal
| tugas konsol aplikasi apabila diperlukan.
*/

// Perintah contoh bawaan Laravel untuk menampilkan kutipan inspiratif di terminal
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
