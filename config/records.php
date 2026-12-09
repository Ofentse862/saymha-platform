<?php

$provinces = ['Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal', 'Limpopo', 'Mpumalanga', 'Northern Cape', 'North West', 'Western Cape'];

return [
    'programme' => ['label' => 'Programmes', 'public' => '/programmes', 'fields' => [
        'summary' => ['Summary', 'textarea'], 'objectives' => ['Objectives', 'textarea'], 'target_population' => ['Target population', 'text'],
        'coordinator' => ['Coordinator', 'text'], 'nature' => ['Nature', 'select', ['Ongoing programme', 'Project', 'Campaign']],
        'milestones' => ['Milestones', 'textarea'], 'indicators' => ['Monitoring indicators', 'textarea'],
        'budget_rands' => ['Budget (rand)', 'number'], 'expenditure_rands' => ['Expenditure to date (rand)', 'number'],
        'outputs' => ['Outputs recorded (what was delivered)', 'textarea'], 'outcomes' => ['Outcomes recorded (verified change)', 'textarea'],
    ]],
    'chapter' => ['label' => 'Chapters', 'public' => '/chapters', 'fields' => [
        'province' => ['Province', 'select', $provinces], 'representative' => ['Representative', 'text'], 'summary' => ['Description', 'textarea'],
        'meetings' => ['Meetings held', 'textarea'], 'reports' => ['Reports submitted', 'textarea'],
    ]],
    'partner' => ['label' => 'Partners', 'public' => '/partnerships', 'fields' => [
        'organisation_type' => ['Type of organisation', 'text'], 'contact_person' => ['Contact person', 'text'], 'contact_email' => ['Contact email', 'text'],
        'agreement' => ['Agreement type', 'select', ['None', 'Letter of intent', 'Memorandum of Understanding', 'Service agreement']],
        'agreement_expires' => ['Agreement expiry date', 'date'], 'joint_activities' => ['Joint activities', 'textarea'], 'outcomes' => ['Outcomes', 'textarea'],
    ]],
    'event' => ['label' => 'Events', 'public' => '/events', 'fields' => [
        'starts_at' => ['Starts', 'datetime-local'], 'venue' => ['Venue or online link', 'text'], 'summary' => ['Description', 'textarea'],
        'audience' => ['Who it is for', 'text'], 'registration_url' => ['Registration link', 'text'],
    ]],
];
