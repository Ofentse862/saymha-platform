<?php

/*
 * The organisation's legal identity and office-bearers, shown in the footer, on About, Leadership,
 * Contact and the legal pages. A null value means the fact has not yet been supplied: it is never
 * invented. Outside production a null value is shown as a marked placeholder so it is easy to find;
 * in production it is simply left out. Set each value in the environment (or here) once it is confirmed.
 */
return [
    'show_placeholders' => env('ORG_SHOW_PLACEHOLDERS', env('APP_ENV') !== 'production'),
    'legal_name' => 'South African Youth Mental Health Association',
    'short_name' => 'SAYMHA',
    'website' => 'www.saymha.org.za',

    'legal_form' => env('ORG_LEGAL_FORM'),
    'registration_number' => env('ORG_REGISTRATION_NUMBER'),
    'registration_date' => env('ORG_REGISTRATION_DATE'),
    'npo_number' => env('ORG_NPO_NUMBER'),
    'pbo_number' => env('ORG_PBO_NUMBER'),
    'tax_reference' => env('ORG_TAX_REFERENCE'),
    'registered_address' => env('ORG_REGISTERED_ADDRESS'),
    'physical_address' => env('ORG_PHYSICAL_ADDRESS'),
    'postal_address' => env('ORG_POSTAL_ADDRESS'),
    'email' => env('ORG_EMAIL'),
    'phone' => env('ORG_PHONE'),
    'information_officer_registration' => env('ORG_INFORMATION_OFFICER_REGISTRATION'),

    'labels' => [
        'legal_form' => ['Legal form', 'LEGAL FORM'],
        'registration_number' => ['Registration number', 'REGISTRATION NUMBER'],
        'registration_date' => ['Date of registration', 'DATE OF REGISTRATION'],
        'npo_number' => ['NPO number', 'NPO NUMBER'],
        'pbo_number' => ['PBO number', 'PBO NUMBER'],
        'tax_reference' => ['Income tax reference', 'TAX REFERENCE NUMBER'],
        'registered_address' => ['Registered address', 'REGISTERED ADDRESS'],
        'physical_address' => ['Physical address', 'PHYSICAL ADDRESS'],
        'postal_address' => ['Postal address', 'POSTAL ADDRESS'],
        'email' => ['Email', 'EMAIL ADDRESS'],
        'phone' => ['Telephone', 'TELEPHONE NUMBER'],
    ],

    'people' => [
        ['office' => 'Executive Director and Founder', 'name' => 'Ofentse Percy Mohloke', 'note' => 'Leads the organisation and signs each of its policies. Information Officer under the Protection of Personal Information Act.'],
        ['office' => 'Chairperson of the Board', 'name' => env('ORG_CHAIRPERSON'), 'note' => 'To be appointed under the Board Charter.'],
        ['office' => 'Secretary of the Board', 'name' => env('ORG_SECRETARY'), 'note' => 'Keeps the register of directors and the minutes.'],
        ['office' => 'Treasurer', 'name' => env('ORG_TREASURER'), 'note' => 'Oversees the financial records and annual statements.'],
        ['office' => 'Safeguarding Lead', 'name' => env('ORG_SAFEGUARDING_LEAD'), 'note' => 'Receives every safeguarding concern. Until appointed, the Executive Director holds this duty.'],
    ],
];
