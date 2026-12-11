<?php

$provinces = ['Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal', 'Limpopo', 'Mpumalanga', 'Northern Cape', 'North West', 'Western Cape'];

$opportunityCategories = ['Volunteer opportunities', 'Membership opportunities', 'Fellowships', 'Research opportunities', 'Editorial opportunities',
    'Writing and publication calls', 'Book chapter calls', 'Programme applications', 'Cohort applications', 'Leadership opportunities',
    'Chapter opportunities', 'Institutional collaboration', 'Learning and development'];

return [
    'programme' => ['label' => 'Programmes', 'public' => '/programmes', 'fields' => [
        'summary' => ['Summary', 'textarea'], 'objectives' => ['Objectives', 'textarea'], 'target_population' => ['Target population', 'text'],
        'coordinator' => ['Coordinator', 'text'], 'nature' => ['Nature', 'select', ['Ongoing programme', 'Project', 'Campaign']],
        'milestones' => ['Milestones', 'textarea'], 'indicators' => ['Monitoring indicators', 'textarea'],
        'budget_rands' => ['Budget (rand)', 'number'], 'expenditure_rands' => ['Expenditure to date (rand)', 'number'],
        'outputs' => ['Outputs recorded (what was delivered)', 'textarea'], 'outcomes' => ['Outcomes recorded (verified change)', 'textarea'],
        'programme_status' => ['Status shown publicly', 'select', ['Ongoing', 'Open for participation', 'Upcoming', 'Completed']],
        'activities' => ['Activities', 'textarea'], 'participation' => ['Participation requirements', 'textarea'], 'illustrative' => ['Illustrative record', 'select', ['Yes']],
    ]],
    'chapter' => ['label' => 'Chapters', 'public' => '/chapters', 'fields' => [
        'province' => ['Province', 'select', $provinces], 'representative' => ['Representative', 'text'], 'summary' => ['Description', 'textarea'],
        'meetings' => ['Meetings held', 'textarea'], 'reports' => ['Reports submitted', 'textarea'],
        'coverage' => ['Geographic coverage', 'text'], 'activities' => ['Chapter activities', 'textarea'], 'leadership' => ['Leadership information (verified only)', 'textarea'],
        'illustrative' => ['Illustrative record', 'select', ['Yes']],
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
    'opportunity' => ['label' => 'Opportunities', 'public' => '/opportunities', 'fields' => [
        'category' => ['Category', 'select', $opportunityCategories],
        'opp_status' => ['Opportunity status', 'select', ['Open', 'Upcoming', 'Closed', 'Archived']],
        'summary' => ['Short description', 'textarea'], 'background' => ['Background', 'textarea'], 'purpose' => ['Purpose', 'textarea'],
        'responsibilities' => ['Responsibilities or participation expectations', 'textarea'],
        'eligibility_summary' => ['Eligibility summary', 'text'], 'eligibility' => ['Eligibility', 'textarea'], 'requirements' => ['Requirements', 'textarea'],
        'process' => ['Application process', 'textarea'], 'opens' => ['Opens', 'date'], 'deadline' => ['Application deadline', 'date'],
        'important_dates' => ['Important dates', 'textarea'], 'faqs' => ['Frequently asked questions (a question line, then its answer line, separated by a blank line)', 'textarea'],
        'apply_kind' => ['Application pathway', 'select', ['volunteer', 'membership', 'research', 'editorial', 'fellowship', 'enquiry', 'external']],
        'apply_url' => ['External application link (only for the external pathway)', 'text'], 'programme' => ['Related programme', 'text'],
        'illustrative' => ['Illustrative record', 'select', ['Yes']],
    ]],
    'cohort' => ['label' => 'Fellowships and cohorts', 'public' => '/fellowships', 'fields' => [
        'cohort_status' => ['Cohort status', 'select', ['Applications open', 'Upcoming', 'In progress', 'Completed']],
        'programme' => ['Programme', 'text'], 'summary' => ['Overview', 'textarea'], 'objectives' => ['Programme objectives', 'textarea'],
        'eligibility' => ['Eligibility', 'textarea'], 'selection' => ['Selection process', 'textarea'], 'schedule' => ['Programme schedule', 'textarea'],
        'activities' => ['Activities and assignments', 'textarea'], 'materials' => ['Learning materials', 'textarea'], 'announcements' => ['Cohort announcements', 'textarea'],
        'deadline' => ['Application deadline', 'date'], 'starts' => ['Starts', 'date'], 'ends' => ['Ends', 'date'], 'places' => ['Number of places', 'number'],
        'completion' => ['Completion requirements', 'textarea'], 'illustrative' => ['Illustrative record', 'select', ['Yes']],
    ]],
    'publication' => ['label' => 'Publications and calls', 'public' => '/editorial', 'fields' => [
        'pub_kind' => ['Kind', 'select', ['Book project', 'Edited volume', 'Working paper series', 'Research brief series', 'Journal-style collection']],
        'pub_status' => ['Stage', 'select', ['Call for contributions open', 'In editorial review', 'In production', 'Published', 'Planned']],
        'theme' => ['Editorial theme', 'textarea'], 'summary' => ['Overview', 'textarea'], 'call' => ['Call for contributions', 'textarea'],
        'requirements' => ['Chapter or article requirements', 'textarea'], 'guidelines' => ['Contributor guidelines', 'textarea'],
        'process' => ['Editorial process', 'textarea'], 'deadline' => ['Submission deadline', 'date'], 'updates' => ['Publication updates', 'textarea'],
        'illustrative' => ['Illustrative record', 'select', ['Yes']],
    ]],
];
