# System Architecture

Full reasoning: `saymha-platform/ARCHITECTURE.md`. Summary of what is decided.

- One Laravel 13 modular monolith serves the public site, My SAYMHA and the administration area from one database and one account system.
- Admin: Filament 5 (MIT). Public pages: Blade templates with the approved green and cream design system.
- Database: MariaDB in production; SQLite for local development and tests.
- Modules: Identity, Content, Applications, Membership, Volunteering, Learning, Research, Programmes, Chapters, Partnerships, Finance, Notifications, Audit.
- Relationships (member, volunteer, researcher, learner) are separate records attached to one user; an account grants none of them.
- Access levels: public, registered, approved. Server-side policies enforce every restricted action.
- Intended destinations survive sign-in through a server-held intent keyed to the session; only relative, allow-listed paths are accepted (no open redirect).
- Learning: native lean module first; Moodle remains a later, separately hosted option bridged by single sign-on and a progress sync. No second learner account system.
- Payments: payment and donation records with statuses; no gateway active.
- Email: SMTP through the existing domain mailbox, templates stored in the database; log driver in development.
