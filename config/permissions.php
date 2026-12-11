<?php

/*
 * Role-based permissions. A role grants only the permissions listed here; '*' grants all.
 * Controllers check permissions, never role names, so a duty can be moved between roles
 * by editing this file.
 */
return [
    'roles' => [
        'super_admin' => ['label' => 'Super administrator', 'permissions' => ['*']],
        'membership_reviewer' => ['label' => 'Membership reviewer', 'permissions' => ['review.membership', 'users.view', 'export.applications']],
        'volunteer_coordinator' => ['label' => 'Volunteer coordinator', 'permissions' => ['review.volunteer', 'volunteers.manage', 'users.view', 'export.applications', 'export.volunteers']],
        'research_editor' => ['label' => 'Research editor', 'permissions' => ['review.research', 'review.editorial', 'library.manage', 'export.applications']],
        'content_editor' => ['label' => 'Content editor', 'permissions' => ['review.fellowship', 'export.applications', 'content.manage', 'enquiries.manage', 'library.manage']],
        'learning_admin' => ['label' => 'Learning administrator', 'permissions' => ['learning.manage', 'export.learning']],
        'finance_officer' => ['label' => 'Finance officer', 'permissions' => ['finance.view', 'finance.export', 'finance.refund', 'users.view']],
    ],
    'labels' => [
        'review.membership' => 'Review membership applications', 'review.volunteer' => 'Review volunteer applications', 'review.research' => 'Review research submissions', 'review.editorial' => 'Review Editorial Office submissions', 'review.fellowship' => 'Review fellowship and cohort applications',
        'volunteers.manage' => 'Manage volunteer roles, hours and certificates', 'learning.manage' => 'Manage courses, lessons, quizzes and results',
        'content.manage' => 'Manage programmes, chapters, partners and events', 'enquiries.manage' => 'Handle enquiries', 'library.manage' => 'Manage the Research Library',
        'finance.view' => 'View payments', 'finance.export' => 'Export payments', 'finance.refund' => 'Record refunds', 'users.view' => 'View user accounts',
        'users.manage' => 'Manage accounts and roles', 'audit.view' => 'View the audit log', 'settings.manage' => 'Change settings',
        'export.applications' => 'Export applications', 'export.volunteers' => 'Export volunteer records', 'export.learning' => 'Export learning records',
    ],
];
