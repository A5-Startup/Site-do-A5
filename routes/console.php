<?php

// Manipulação GET
Route::get('/formulario', function (Illuminate\Http\Request $request) {
    return "Olá, " . e($request->query('name', 'Visitante')) . "! (GET)\n";
});

// Manipulação POST
Route::post('/formulario', function (Illuminate\Http\Request $request) {
    return response()
        ->json(['mensagem' => "Olá, " . e($request->input('name')) . "! (POST)"],200,[],JSON_UNESCAPED_UNICODE);
});
