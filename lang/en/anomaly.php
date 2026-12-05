<?php

declare(strict_types=1);

return [
    'severity' => [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ],
    'status' => [
        'pending' => 'Pending Review',
        'investigating' => 'Investigating',
        'resolved' => 'Resolved',
        'dismissed' => 'Dismissed',
    ],
    'types' => [
        'clock_drift' => 'Clock Drift',
        'impossible_travel' => 'Impossible Travel',
        'unknown_credential' => 'Unrecognized Card',
        'rapid_duplicate' => 'Rapid Duplicate',
    ],
    'columns' => [
        'created_at' => 'Detected At',
        'type' => 'Anomaly Type',
        'severity' => 'Severity',
        'device' => 'Device / Gate',
        'person' => 'Student / Person',
        'unidentified' => 'Unidentified',
        'status' => 'Review Status',
    ],
    'actions' => [
        'resolve' => 'Resolve',
        'resolution_notes' => 'Resolution Notes',
        'dismiss' => 'Dismiss',
    ],
];
