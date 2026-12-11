"""Single source of truth for the organisation's legal identity, people and document control.

Every value that has not been supplied is a clearly marked placeholder in square brackets.
Replace the placeholder text here once, run build.py, and every document updates.
Nothing in this file has been invented: facts that are not on file stay as placeholders.
"""

LEGAL_NAME = 'South African Youth Mental Health Association'
ABBREVIATION = 'SAYMHA'
WEBSITE = 'www.saymha.org.za'

# (label, value). A value in [square brackets] is a placeholder awaiting the founder.
IDENTITY = [
    ('Full legal name', LEGAL_NAME),
    ('Short name', 'SAYMHA'),
    ('Legal form', '[LEGAL FORM TO BE CONFIRMED]'),
    ('Registration number', '[REGISTRATION NUMBER TO BE CONFIRMED]'),
    ('Date of registration', '[DATE OF REGISTRATION TO BE CONFIRMED]'),
    ('Non-profit organisation (NPO) number', '[NPO NUMBER TO BE CONFIRMED]'),
    ('Public benefit organisation (PBO) number', '[PBO NUMBER TO BE CONFIRMED, OR "NOT YET APPLIED FOR"]'),
    ('Income tax reference number', '[TAX REFERENCE NUMBER TO BE CONFIRMED]'),
    ('Registered address', '[REGISTERED ADDRESS TO BE CONFIRMED]'),
    ('Physical address', '[PHYSICAL ADDRESS TO BE CONFIRMED]'),
    ('Postal address', '[POSTAL ADDRESS TO BE CONFIRMED]'),
    ('General email address', '[ORGANISATIONAL EMAIL ADDRESS TO BE CONFIRMED]'),
    ('Telephone', '[TELEPHONE NUMBER TO BE CONFIRMED]'),
    ('Website', WEBSITE),
]

FOUNDER = 'Ofentse Percy Mohloke'
FOUNDER_TITLE = 'Executive Director and Founder'

# (office, name, note)
PEOPLE = [
    ('Executive Director and Founder', FOUNDER, 'Leads the organisation, signs each document in this suite and holds the delegated authority of the Board until further office-bearers are appointed.'),
    ('Chairperson of the Board', '[NAME TO BE CONFIRMED]', 'To be appointed under the Board Charter.'),
    ('Company or Board Secretary', '[NAME TO BE CONFIRMED]', 'Keeps the register of directors and the minutes.'),
    ('Treasurer or Finance Officer', '[NAME TO BE CONFIRMED]', 'Oversees the financial records and annual statements.'),
    ('Safeguarding Lead', '[NAME TO BE CONFIRMED]', 'Receives every safeguarding concern. Until appointed, the Executive Director holds this duty.'),
    ('Information Officer (POPIA)', FOUNDER, 'Designated as the head of the organisation. [REGISTRATION WITH THE INFORMATION REGULATOR TO BE CONFIRMED]'),
]

VERSION = '1.1'
ISSUE_DATE = '11 December 2026'
NEXT_REVIEW = 'December 2027'
HISTORY = [
    ('1.0', '5 December 2026', 'First issue of the public document suite.', FOUNDER),
    ('1.1', ISSUE_DATE, 'Organisation details, named office-bearers, document control and approval added.', FOUNDER),
]
BOARD_ADOPTION = '[BOARD RESOLUTION REFERENCE AND DATE TO BE CONFIRMED]'
