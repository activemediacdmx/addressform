<?php

declare(strict_types=1);

use AddressForm\Http\Controllers\CodigoPostalController;
use AddressForm\Http\Controllers\DireccionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DireccionController::class, 'index'])->name('direcciones.index');
Route::get('/crear', [DireccionController::class, 'create'])->name('direcciones.create');
Route::post('/', [DireccionController::class, 'store'])->name('direcciones.store');
Route::get('/{direccion}/editar', [DireccionController::class, 'edit'])->name('direcciones.edit');
Route::put('/{direccion}', [DireccionController::class, 'update'])->name('direcciones.update');
Route::patch('/{direccion}/principal', [DireccionController::class, 'marcarPrincipal'])->name('direcciones.principal');
Route::delete('/{direccion}', [DireccionController::class, 'destroy'])->name('direcciones.destroy');

// Búsqueda de código postal SEPOMEX (JSON)
Route::get('/buscar-cp/{codigo}', [CodigoPostalController::class, 'buscar'])
    ->where('codigo', '[0-9]{1,5}')
    ->name('cp.buscar');
