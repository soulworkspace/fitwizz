<?php

/*
 * Only overrides what FITWIZZ needs; every other Livewire option keeps the package default
 * (Livewire merges this file over its own config).
 */
return [
    'temporary_file_upload' => [
        'disk' => null,
        // Exercise demo videos up to 100 MB (Filament admin). Also raise upload_max_filesize /
        // post_max_size in php.ini (or .user.ini on cPanel) to at least 110M.
        'rules' => ['required', 'file', 'max:102400'],
        'directory' => null,
        'middleware' => 'throttle:60,1',
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 10, // minutes
        'cleanup' => true,
    ],
];
