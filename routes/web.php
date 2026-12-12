<?php

use Illuminate\Support\Facades\Route;

// Sin login: entra directo a la portada de Bienes. La pantalla de carga (PantallaCarga.tsx)
// aparece en cada apertura o recarga de cualquier página.
Route::redirect('/', '/bienes')->name('home');
