<?php

// Only the keys set here override Livewire's own config (merged per top-level key).
return [
    'temporary_file_upload' => [
        // Never the public disk: production sets FILESYSTEM_DISK=public, which put uploads (a PHP web shell among them)
        // under /storage/livewire-tmp where the web server ran them.
        'disk' => 'local',
        // Avatars and spreadsheet imports are the only uploads; `mimes` also refuses any .php-like name.
        'rules' => ['required', 'file', 'max:12288', 'mimes:png,jpg,jpeg,webp,gif,xlsx,xls,csv,txt'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['png', 'gif', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
