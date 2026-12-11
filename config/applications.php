<?php

/*
 * Configurable application forms. Each kind has ordered sections; each section has fields.
 * Field types: text, textarea, select, checkboxes, checkbox, file.
 */
$provinces = ['Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal', 'Limpopo', 'Mpumalanga', 'Northern Cape', 'North West', 'Western Cape'];

$vol = require __DIR__.'/volunteering.php';

return [
    'membership' => [
        'title' => 'Membership Application',
        'categories' => ['Professional', 'Student and Early-Career', 'Associate'],
        'sections' => [
            'personal' => ['title' => 'Personal information', 'fields' => [
                'phone' => ['label' => 'Contact number', 'type' => 'text', 'required' => true],
                'province' => ['label' => 'Province', 'type' => 'select', 'options' => $provinces, 'required' => true],
                'city' => ['label' => 'Town or city', 'type' => 'text', 'required' => true],
            ]],
            'background' => ['title' => 'Professional and academic background', 'fields' => [
                'category' => ['label' => 'Membership category', 'type' => 'select', 'options' => ['Professional', 'Student and Early-Career', 'Associate'], 'required' => true],
                'occupation' => ['label' => 'Current occupation or field of study', 'type' => 'text', 'required' => true],
                'institution' => ['label' => 'Organisation or institution', 'type' => 'text', 'required' => true],
                'qualification' => ['label' => 'Highest qualification', 'type' => 'text', 'required' => true],
            ]],
            'registration' => ['title' => 'Professional registration', 'fields' => [
                'registration_body' => ['label' => 'Registration body, if applicable', 'type' => 'text'],
                'registration_number' => ['label' => 'Registration number, if applicable', 'type' => 'text'],
            ]],
            'interests' => ['title' => 'Areas of interest', 'fields' => [
                'interests' => ['label' => 'Areas of interest', 'type' => 'checkboxes', 'required' => true, 'options' => [
                    'Research and Scholarship', 'Youth Mental Health Education and Advocacy', 'Policy and Institutional Engagement',
                    'Neurodivergence and Inclusive Education', 'Youth Leadership and Recognition']],
            ]],
            'motivation' => ['title' => 'Motivation and contribution', 'fields' => [
                'motivation' => ['label' => 'Why would you like to join SAYMHA?', 'type' => 'textarea', 'required' => true],
                'contribution' => ['label' => 'How would you contribute to its work?', 'type' => 'textarea', 'required' => true],
            ]],
            'documents' => ['title' => 'Supporting documents', 'fields' => [
                'cv' => ['label' => 'Curriculum vitae (PDF, up to 5 MB)', 'type' => 'file'],
            ]],
            'declarations' => ['title' => 'Declarations and consent', 'fields' => [
                'decl_true' => ['label' => 'I confirm that the information provided is accurate.', 'type' => 'checkbox', 'required' => true],
                'decl_review' => ['label' => 'I understand that my application will be reviewed by SAYMHA and that membership is an organisational affiliation, not professional registration or accredited CPD.', 'type' => 'checkbox', 'required' => true],
                'decl_popia' => ['label' => 'I consent to SAYMHA processing this information to assess my application.', 'type' => 'checkbox', 'required' => true],
                'directory' => ['label' => 'I agree to appear in the SAYMHA member directory once approved (optional).', 'type' => 'checkbox'],
            ]],
        ],
    ],
    'volunteer' => [
        'title' => 'Volunteer Application',
        'categories' => [],
        'sections' => [
            'personal' => ['title' => 'Personal information', 'fields' => [
                'phone' => ['label' => 'Contact number', 'type' => 'text', 'required' => true],
                'province' => ['label' => 'Province', 'type' => 'select', 'options' => $provinces, 'required' => true],
                'city' => ['label' => 'Town or city', 'type' => 'text', 'required' => true],
            ]],
            'availability' => ['title' => 'Areas, availability and mode', 'fields' => [
                'interests' => ['label' => 'Which areas would you like to contribute to?', 'type' => 'checkboxes', 'required' => true, 'options' => array_column($vol['departments'], 'name')],
                'mode' => ['label' => 'Remote or in person', 'type' => 'select', 'options' => $vol['modes'], 'required' => true],
                'availability' => ['label' => 'When are you available?', 'type' => 'select', 'options' => ['Weekdays', 'Weekends', 'Evenings', 'Flexible'], 'required' => true],
                'commitment' => ['label' => 'Time you can commit', 'type' => 'select', 'options' => $vol['commitments'], 'required' => true],
            ]],
            'motivation' => ['title' => 'Motivation and experience', 'fields' => [
                'motivation' => ['label' => 'Why would you like to volunteer with SAYMHA?', 'type' => 'textarea', 'required' => true],
                'experience' => ['label' => 'Relevant experience', 'type' => 'textarea'],
            ]],
            'declarations' => ['title' => 'Declarations and consent', 'fields' => [
                'decl_true' => ['label' => 'I confirm that the information provided is accurate.', 'type' => 'checkbox', 'required' => true],
                'decl_induction' => ['label' => 'I understand that approval does not allow me to start without completing the compulsory induction and any training or screening that applies to my role.', 'type' => 'checkbox', 'required' => true],
                'decl_popia' => ['label' => 'I consent to SAYMHA processing this information to assess my application.', 'type' => 'checkbox', 'required' => true],
            ]],
        ],
    ],
    'research' => [
        'title' => 'Research Submission',
        'categories' => [],
        'sections' => [
            'details' => ['title' => 'Submission details', 'fields' => [
                'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
                'type' => ['label' => 'Type of submission', 'type' => 'select', 'options' => ['Working paper', 'Research brief', 'Manuscript', 'Other'], 'required' => true],
                'abstract' => ['label' => 'Abstract', 'type' => 'textarea', 'required' => true],
                'keywords' => ['label' => 'Keywords (separated by commas)', 'type' => 'text', 'required' => true],
            ]],
            'authors' => ['title' => 'Authors', 'fields' => [
                'authors' => ['label' => 'Authors and affiliations', 'type' => 'textarea', 'required' => true],
            ]],
            'manuscript' => ['title' => 'Manuscript', 'fields' => [
                'manuscript' => ['label' => 'Manuscript (PDF, up to 5 MB)', 'type' => 'file', 'required' => true],
            ]],
            'declarations' => ['title' => 'Declarations', 'fields' => [
                'decl_original' => ['label' => 'This is the authors\' own work and is not under consideration elsewhere.', 'type' => 'checkbox', 'required' => true],
                'decl_ethics' => ['label' => 'Where the work involves human participants, ethics approval has been obtained and is stated in the manuscript.', 'type' => 'checkbox', 'required' => true],
                'decl_popia' => ['label' => 'I consent to SAYMHA processing this information for editorial review.', 'type' => 'checkbox', 'required' => true],
            ]],
        ],
    ],
    'editorial' => [
        'title' => 'Editorial Office Submission',
        'categories' => [],
        'sections' => [
            'details' => ['title' => 'About your contribution', 'fields' => [
                'category' => ['label' => 'Type of contribution', 'type' => 'select', 'options' => ['Article', 'Essay', 'Opinion piece', 'Research commentary', 'Book chapter', 'Review'], 'required' => true],
                'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
                'summary' => ['label' => 'Summary (what the piece argues or reports)', 'type' => 'textarea', 'required' => true],
                'keywords' => ['label' => 'Keywords (separated by commas)', 'type' => 'text'],
            ]],
            'contributor' => ['title' => 'Contributor', 'fields' => [
                'bio' => ['label' => 'Short biography and affiliation', 'type' => 'textarea', 'required' => true],
                'coauthors' => ['label' => 'Co-contributors, if any', 'type' => 'textarea'],
            ]],
            'manuscript' => ['title' => 'Manuscript', 'fields' => [
                'manuscript' => ['label' => 'Manuscript (PDF, up to 5 MB)', 'type' => 'file', 'required' => true],
            ]],
            'declarations' => ['title' => 'Declarations', 'fields' => [
                'decl_original' => ['label' => 'This is my own work, or I hold the right to submit it, and it is not under consideration elsewhere.', 'type' => 'checkbox', 'required' => true],
                'decl_editorial' => ['label' => 'I understand that submission does not guarantee publication and that the Editorial Office may ask for revisions.', 'type' => 'checkbox', 'required' => true],
                'decl_popia' => ['label' => 'I consent to SAYMHA processing this information for editorial review.', 'type' => 'checkbox', 'required' => true],
            ]],
        ],
    ],
    'fellowship' => [
        'title' => 'Fellowship and Cohort Application',
        'categories' => [],
        'sections' => [
            'personal' => ['title' => 'Personal information', 'fields' => [
                'phone' => ['label' => 'Contact number', 'type' => 'text', 'required' => true],
                'province' => ['label' => 'Province', 'type' => 'select', 'options' => $provinces, 'required' => true],
                'city' => ['label' => 'Town or city', 'type' => 'text', 'required' => true],
            ]],
            'background' => ['title' => 'Background', 'fields' => [
                'occupation' => ['label' => 'Current occupation or field of study', 'type' => 'text', 'required' => true],
                'institution' => ['label' => 'Organisation or institution', 'type' => 'text', 'required' => true],
                'experience' => ['label' => 'Relevant experience', 'type' => 'textarea'],
            ]],
            'motivation' => ['title' => 'Motivation and commitment', 'fields' => [
                'motivation' => ['label' => 'Why do you wish to take part in this programme?', 'type' => 'textarea', 'required' => true],
                'contribution' => ['label' => 'What would you contribute to the cohort and take back to your community?', 'type' => 'textarea', 'required' => true],
                'schedule' => ['label' => 'Can you attend the programme schedule as published?', 'type' => 'select', 'options' => ['Yes, in full', 'Yes, with a few expected absences', 'Not sure yet'], 'required' => true],
            ]],
            'declarations' => ['title' => 'Declarations and consent', 'fields' => [
                'decl_true' => ['label' => 'I confirm that the information provided is accurate.', 'type' => 'checkbox', 'required' => true],
                'decl_selection' => ['label' => 'I understand that places are limited and that selection follows the published criteria.', 'type' => 'checkbox', 'required' => true],
                'decl_popia' => ['label' => 'I consent to SAYMHA processing this information to assess my application.', 'type' => 'checkbox', 'required' => true],
            ]],
        ],
    ],
];
