<?php

declare(strict_types=1);

return [
    'target_type' => [
        'all' => 'All School Members',
        'grade' => 'Specific Grade',
        'class' => 'Specific Class',
    ],
    'status' => [
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'sending' => 'Sending',
        'sent' => 'Sent',
        'cancelled' => 'Cancelled',
    ],
    'fields' => [
        'title' => 'Announcement Title',
        'content' => 'Message / Announcement Content',
        'target_type' => 'Target Audience',
        'target_all' => 'All Guardians',
        'target_grade' => 'By Grade Level',
        'target_class' => 'By Class Group',
        'target_id' => 'Select Grade / Class',
        'scheduled_at' => 'Schedule Delivery (Optional)',
        'scheduled_help' => 'Leave empty to save as draft or send immediately',
    ],
    'columns' => [
        'title' => 'Title',
        'target' => 'Target',
        'col_all' => 'All Students',
        'col_grade' => 'Grade',
        'col_class' => 'Class',
        'status' => 'Status',
        'sent_count' => 'Sent',
        'published_at' => 'Published At',
        'not_published' => 'Not published',
    ],
    'actions' => [
        'send_now' => 'Send Now',
    ],
];
