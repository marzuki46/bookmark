<?php

return [
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => 'file|mimes:jpg,jpeg,png,webp|max:51200',
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_upload_time' => 15,
        'cleanup' => true,
    ],
];
