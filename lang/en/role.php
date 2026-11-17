<?php

declare(strict_types=1);

return [
    'roles' => [
        'super_admin' => 'Super Administrator (Platform)',
        'foundation' => 'Foundation Board',
        'school_admin' => 'School Administrator',
        'staff' => 'Staff / Educational Personnel',
        'homeroom_teacher' => 'Homeroom Teacher / Educator',
        'guardian' => 'Parent / Guardian',
    ],
    'descriptions' => [
        'super_admin' => 'Full access across all systems, global platform governance, and school tenant management.',
        'foundation' => 'Foundation board member with monitoring access across all schools, aggregate dashboards, and anomalies.',
        'school_admin' => 'Primary school manager for school data, scanner settings, and user access at the school level.',
        'staff' => 'Administrative personnel and gate operators with access to RFID card operations, enrollment, and daily attendance.',
        'homeroom_teacher' => 'Class educators with verification access to class attendance and student leave requests.',
        'guardian' => 'Parent or guardian with student attendance monitoring access and leave request submissions.',
    ],
    'fields' => [
        'order' => 'Order / Hierarchy Level',
    ],
    'actions' => [
        'view_matrix' => 'View Permission Matrix',
    ],
];
