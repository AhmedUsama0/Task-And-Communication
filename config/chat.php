<?php

return [
    'max_file_size' => env('CHAT_MAX_FILE_SIZE', 10240), // KB
    'allowed_mimes' => [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip'],
    ],
    'group' => [
        'max_participants' => env('CHAT_GROUP_MAX_PARTICIPANTS', 50),
    ],
    's3_prefix' => 'chat-attachments',
];
