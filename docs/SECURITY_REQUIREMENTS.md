# Security Requirements

Detail: `saymha-platform/SECURITY.md`. Non-negotiables for the build:
- Argon2id or bcrypt hashing; rate-limited login and reset; generic reset messages.
- Email verification before restricted actions; Google sign-in shares name and email only, links only to a matching verified email.
- Server-side policies for every restricted action; applicants see only their own records.
- Redirect targets validated as relative allow-listed paths.
- CSRF on all forms; validated input; parameterised queries; upload type, size and storage outside web root.
- Staff accounts require a second factor.
- Append-only audit log of consequential actions.
- POPIA: collect the minimum; no under-18 logins; no safeguarding case content stored.
- Humans make every consequential application decision.
