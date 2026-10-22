<?php

declare(strict_types=1);

return [
    'roles' => [
        'super_admin' => 'Super Administrator (Platform)',
        'school_admin' => 'School Administrator',
        'principal' => 'Principal',
        'curriculum_head' => 'Curriculum Head',
        'student_affairs_head' => 'Student Affairs Head',
        'homeroom_teacher' => 'Homeroom Teacher',
        'teacher' => 'Subject Teacher',
        'operator' => 'Attendance Operator',
    ],
    'descriptions' => [
        'super_admin' => 'Full access across all schools and tenant management.',
        'school_admin' => 'Primary school manager for school data, scanner settings, and user access.',
        'principal' => 'School executive with monitoring access to dashboards, attendance reports, and anomalies.',
        'curriculum_head' => 'Manager for curriculum, timetable sessions, academic calendars, and class summaries.',
        'student_affairs_head' => 'Student affairs coordinator managing student leaves, discipline anomalies, and card issuance.',
        'homeroom_teacher' => 'Class mentor with verification access to attendance and leave requests of assigned students.',
        'teacher' => 'Subject instructor with access to session-based attendance.',
        'operator' => 'Gate scanner operator with manual mark ability and card enrollment access.',
    ],
    'actions' => [
        'view_matrix' => 'View Permission Matrix',
    ],
];
