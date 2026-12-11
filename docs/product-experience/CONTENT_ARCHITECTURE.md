# Content architecture

Written content added: the Editorial Office page (types, guidelines, process), cohort process, chapter explanation, collection pages, application statuses, form sections for editorial and fellowship applications, and the demonstration records in `database/seeders/DemonstrationSeeder.php` (13 opportunities, 3 cohorts, 3 publications, 1 chapter, 2 accounts).

## Rules
- Founder wording rules kept: no personal names, registration details, addresses, office-bearers or placeholders; the R180 amount appears only where payment is explained.
- Demonstration records: all carry `illustrative = Yes`, show an "Illustrative record" label, and are created only by `php artisan saymha:demo` outside production. `php artisan saymha:demo --remove` deletes them and the `@demo.saymha.invalid` accounts. Dates are relative to the day of seeding, so re-run the command to refresh them.
- Production starts with no opportunities, cohorts or publications. The pages then show a useful empty state with the standing pathways rather than invented calls.
- The eight existing courses, 41 lessons and 91 questions are untouched. Collections: Mind and Wellbeing holds courses 2 and 5; Neurodiversity and Inclusion holds courses 3 and 6. Courses 1, 4, 7 and 8 (induction, safeguarding, project management, research methods) are organisational and professional courses and stay under Certificate Courses.
