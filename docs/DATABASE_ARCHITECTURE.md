# Database Architecture

Entity design: `saymha-platform/DATABASE_DESIGN.md` (authoritative). Conventions: ULID public identifiers, soft deletes where records matter, timestamps everywhere, foreign keys enforced, audit log in a separate table set.

Foundation migrations (first build step): users, profiles, roles, permissions, role_user, relationships (membership, volunteer, researcher records), applications and their answers, audit_logs, settings, notifications.

Rules: no duplicated person data; a person is one `users` row; money is stored as integer cents; no card data is ever stored; personal data of under-18s only as guardian-consented records without login.
