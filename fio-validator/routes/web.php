<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/download/word/{fileName}', function ($fileName) {
    // Декодируем имя файла из URL
    $fileName = urldecode($fileName);
    $filePath = storage_path('app/' . $fileName);
    
    // Проверка безопасности - только файлы с расширением .docx
    if (!str_ends_with($fileName, '.docx')) {
        abort(403, 'Недопустимый тип файла');
    }
    
    // Проверка существования файла
    if (!file_exists($filePath)) {
        abort(404, 'Файл не найден: ' . $fileName);
    }
    
    // Правильное имя файла для скачивания с поддержкой кириллицы
    $downloadName = mb_convert_encoding($fileName, 'UTF-8', 'UTF-8');
    
    return response()->download($filePath, $downloadName, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'Content-Disposition' => 'attachment; filename*=UTF-8\'\'' . rawurlencode($downloadName),
    ]);
})->name('download.word.file');
