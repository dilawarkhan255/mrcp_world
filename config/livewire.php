<?php

return [
    // The largest temporary upload: an Image Atlas HTML file with its pictures inside.
    // Each upload field keeps its own, smaller limit (MCQ imports 20 MB, textbook 100 MB).
    'temporary_file_upload' => [
        'rules' => ['required', 'file', 'max:524288'],
        'max_upload_time' => 30,
    ],
];
