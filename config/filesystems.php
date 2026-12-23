<?php

declare(strict_types=1);

// The app stores no files for download, so the framework's file routes are off.
return [
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false],
    ],
];
