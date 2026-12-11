# Application logic audit

Traced: registration and login (unchanged), application engine, review, notifications, learning and payments (read, not changed).

## Findings and changes
| Finding | Change |
|---|---|
| Application kinds were hard-coded in five places (admin overview, search, review list, model label, approval branch). | Centralised in `Application::KINDS`, `SUBMISSIONS` and `KIND_LABELS`. |
| Only one open application per kind was possible, which cannot express applying to several calls. | Editorial and fellowship allow one open application per call; membership and volunteer keep one. |
| Approving a research submission was a special case. | Approving any submission kind (research, editorial, fellowship) records acceptance and creates no membership or volunteer relationship. Tested. |
| Applicants saw only a bare status. | Plain-language meaning for every real status, a timeline with reviewer notes, and the call the application was made for. |
| Browser `confirm()` for destructive actions. | Accessible dialog. |
| Applications could not be linked to a call. | `?for=` accepts only published opportunity, cohort or publication records; anything else is 404. Tested. |

Permissions: new `review.editorial` (research editor role) and `review.fellowship` (content editor role). Backend checks use the existing `canReview` per kind; hiding navigation is not relied on. Ownership checks are unchanged and tested for the new kinds.

Not changed: payments, 2FA, sessions (PR 12). Not verified: email notifications for the new kinds are sent by the existing `ApplicationUpdate` notification, which was exercised through approval but not individually asserted.
