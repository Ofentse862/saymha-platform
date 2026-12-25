<?php

return [
    'essay_approved' => env('ESSAY_PAYSTACK_APPROVED', false),
    'essay_close' => env('ESSAY_CLOSE_DATE', '2027-04-30'),
    'fellowship' => [
        'title' => 'Emerging Leaders in Youth Mental Health Fellowship',
        'steps' => [
            'Eligibility and background' => [
                'age' => ['I will be 18–35 when the Fellowship starts in March 2027.', 'check'],
                'resident' => ['I can take part from my country of residence throughout March–October 2027.', 'check'],
                'access' => ['I can participate in English and have access to a suitable device and internet connection.', 'check'],
                'available' => ['I can commit 12–16 hours a month for eight months, attend at least 80% of sessions and complete the capstone and Symposium presentation.', 'check'],
                'name' => ['Full name', 'text'],
                'place' => ['Town or city, and country', 'text'],
                'background' => ['What are you currently doing? Include study, work, independent learning, caring or community responsibilities relevant to this application.', 80],
            ],
            'Motivation and leadership' => [
                'commitment' => ['Which youth mental health issue have you kept coming back to? Describe one thing you have done to understand it and what this Fellowship would help you do next.', 130],
                'leadership' => ['Tell us about a time a group needed direction and you took responsibility. What decision did you personally make, who did it affect and what would you change now?', 140],
                'collaboration' => ['Describe a disagreement that changed how you worked with someone. What was the strongest point they made, and what changed in your joint work?', 100],
            ],
            'Reasoning and initiative' => [
                'reasoning' => ['After a school workshop, requests for support rise from 8 to 20 a month. The principal says the workshop made learners more distressed. Give two plausible explanations for the change. What information would help you distinguish them before advising the school?', 150],
                'context' => ['A free youth service only takes online bookings during school hours. In a South African community you know, who might still be excluded? How would you check your assumptions with those young people without asking them to disclose private experiences?', 120],
                'initiative' => ['You have four weeks, two peers and no funding. What small change would you try in response to that barrier? Describe your first step and one result that would make you change course.', 120],
            ],
            'CV and referee' => [
                'referee' => ['Referee’s full name', 'text'],
                'relationship' => ['How does this academic, professional or community referee know you?', 'text'],
                'ref_email' => ['Referee’s email address', 'email'],
                'permission' => ['I am entitled to share these details and have informed my referee. I agree to reasonable authenticity and reference checks.', 'check'],
                'document' => ['Current CV in PDF format, up to 5 MB', 'pdf'],
            ],
            'Declarations' => [
                'terms' => ['I have read, understood and accept the 2027 Prospectus and Fellowship Terms and Conditions. I commit to ethical conduct, academic integrity and collaboration.', 'check'],
                'authentic' => ['My information is complete and accurate. I completed this application independently, in my own words and without generative AI or other unauthorised assistance.', 'check'],
            ],
        ],
        'criteria' => [
            'reasoning' => ['Critical thinking and intellectual curiosity',25,'Considers competing explanations and specifies evidence that could distinguish them.'],
            'leadership' => ['Leadership potential',20,'Explains personal responsibility, consequences and lessons, regardless of title.'],
            'commitment' => ['Commitment to youth mental health',20,'Shows sustained curiosity through a specific action and a credible next step.'],
            'context' => ['Social and contextual awareness',15,'Identifies a local barrier and a respectful way to check assumptions.'],
            'initiative' => ['Initiative and creativity',10,'Offers a feasible experiment and a meaningful reason to adapt.'],
            'collaboration' => ['Communication and collaboration',10,'Represents another view fairly and shows how listening shaped action.'],
        ],
    ],
    'essay' => [
        'title' => 'Youth Mental Health Essay Competition',
        'steps' => [
            'Entrant and essay' => [
                'name' => ['Full name', 'text'],
                'eligible' => ['I am aged 18 or older and based in South Africa.', 'check'],
                'title' => ['Essay title', 'text'],
                'words' => ['Word count excluding references (1,200–1,800)', 'number'],
                'document' => ['Completed Word essay (.docx), up to 5 MB', 'docx'],
            ],
            'Entry declarations' => [
                'original' => ['This is my own unpublished work, written without generative AI. I have credited all sources and removed identifying details from the essay.', 'check'],
                'rules' => ['I accept the published competition rules and authorise SAYMHA to share my work privately with its judges. My entry requires a verified R50 payment.', 'check'],
            ],
        ],
        'criteria' => [
            'argument' => ['Argument and originality',30,'A distinctive, defensible answer to the question.'],
            'evidence' => ['Evidence and reasoning',25,'Uses credible sources accurately and addresses a counterargument.'],
            'context' => ['South African context',20,'Explains the consequences of a specific barrier for young people.'],
            'response' => ['Practical response',15,'Names a responsible institution, trade-offs and a measure of progress.'],
            'clarity' => ['Clarity and structure',10,'Clear prose, logical structure and traceable references.'],
        ],
    ],
];
