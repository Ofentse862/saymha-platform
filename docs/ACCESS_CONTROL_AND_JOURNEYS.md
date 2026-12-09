# SAYMHA access control matrix and user journeys

Revision of 9 December 2026. This addendum changes the access model in ARCHITECTURE.md and SECURITY.md. Where the two differ, this document wins until the main documents are updated.

## 1. Principle

Public information stays public. An account is needed only when a visitor wants a service that needs one. An account is not a relationship: membership, volunteering, course enrolment, research submission and chapter roles are each established, and where necessary approved, separately.

## 2. Three access levels

| Level | Who | What it unlocks |
|---|---|---|
| 1 Public | Anyone, no account | Everything that explains SAYMHA and what it offers: about, mandate and pillars, programmes, membership information and benefits, volunteering pathways and requirements, the Centre, the full course catalogue with fees, Open Learning descriptions, research areas, public publications, research opportunities and submission guidelines, chapters, partnerships, news, Sponsor a Child, Get help, contact |
| 2 Registered | Verified account | Enrol in courses and use My Learning, manage profile, start and track applications (membership, volunteering, research opportunities), submit research where permitted, notifications, account settings |
| 3 Approved | A person with an approved relationship or permission | Member-only resources and directory (consent-based), volunteer workspace and pathway, restricted research materials, reviewer workspace, chapter administration, internal documents, administration functions |

## 3. Matrix

Y = allowed. A = allowed once the named relationship is approved. R = account required. Blank = no access.

| Capability | Visitor | Registered | Member | Volunteer | Submitter | Reviewer | Chapter lead | Administrator |
|---|---|---|---|---|---|---|---|---|
| Read public pages, course catalogue, fees | Y | Y | Y | Y | Y | Y | Y | Y |
| Read public publications | Y | Y | Y | Y | Y | Y | Y | Y |
| Create an account | Y | | | | | | | |
| Enrol in a course, use My Learning | | R | Y | Y | Y | Y | Y | Y |
| Free courses assigned by pathway (induction, safeguarding) | | | | A | | | A | |
| Apply for membership | | R | | | | | | |
| Apply to volunteer | | R | | | | | | |
| My Membership, member resources, directory listing (optional consent) | | | A | | | | | |
| Volunteer workspace, placements | | | | A | | | | |
| Submit research, track submissions | | R | | | Y | | | |
| Restricted research materials | | | A (designated) | | A | A | | |
| See reviewer feedback (applicant-facing only) | | | | | Y | | | |
| Internal editorial comments | | | | | | Y | | Y |
| Review workspace | | | | | | A | | |
| Chapter administration | | | | | | | A | Y |
| Administration dashboard | | | | | | | | A, by scoped role |
| Final decision on any application | | | | | | | | A, a named person |

Rules:
1. Creating an account grants nothing but Level 2.
2. Being a member does not make someone a volunteer, and the reverse. One account can hold both.
3. The system supports application administration. It never records a final approval or rejection on its own: a named person records every decision.
4. Restricted actions are checked on the server on every request. Hiding a link is never the control.
5. Applicants never see internal assessment notes or reviewer discussion.

## 4. Return to intent

Any restricted action sends the visitor to sign in with a record of where they were going and why (for example: enrol in course 3, begin membership application, submit research).

1. Visitor selects the restricted action.
2. If signed in, go straight to the action.
3. If not, show the sign-in page, which always offers Create an Account.
4. Registration is short. The email address is verified.
5. After verification, the visitor lands on the original action, not on a generic page.

Implementation note: the intent is held in the server-side session (or a signed, short-lived token in the verification link), never in a public cookie on cached pages. Public pages remain fully cacheable and set no cookies.

## 5. Journeys

A. Learner. Catalogue, course page and fee, Enrol in This Course, sign in or create an account, verify email, return to the same course enrolment, confirm (and pay if the course has a fee), course appears in My Learning.

B. Prospective member. Membership page (categories, benefits, eligibility, FAQ), Become a Member, sign in or create an account, verify, membership application in seven short sections with a review step, submit, confirmation, track in My Membership.

C. Volunteer. Volunteering page, choose a pathway, Apply to Volunteer, sign in or create an account, separate volunteer application, review by the team, onboarding instructions, compulsory induction, safeguarding and role requirements, placement.

D. Researcher. Research overview, opportunities and submission guidelines, Submit Research, sign in or create an account, return to the submission form, submit, track in My Research.

E. Existing member. Sign in, My SAYMHA shows only the relationships that exist (membership, and volunteering if approved), member resources.

F. Ordinary visitor. Reads, browses programmes and courses, uses Get help. Never asked to sign in.

## 6. Existing decisions affected

1. Membership categories. The constitution suite defines categories (including a youth member category) and the earlier plan treated youth members as adult-held records. The brief now sets three starting categories: Professional, Student and Early-Career, Associate. These are configurable. The Constitution must be checked before launch, and youth membership needs a decision from the founder.
2. Membership and volunteering. They were previously presented together. They are now separate public pages, separate applications and separate record types.
3. Auth model. The architecture had portal sign-in only. Sign-in and registration are now reached from many public pages, with return to intent.
4. Research submissions. Now a full workflow with submitter, reviewer and administrator permissions, draft, status, revision requests and applicant-facing feedback. Internal comments are stored separately and never exposed.
5. Learning. The earlier native Learning module is unchanged, but My Learning and My Certificates are now the main learner interface, and course catalogue pages are public.
6. Courses must not claim SAQA accreditation, NQF credits or CPD accreditation unless obtained.
7. Professional registration fields are captured only where an applicant claims registration. Membership is not a substitute for statutory registration.
8. Member directory is opt-in with recorded consent, and is hidden entirely for members who decline.
9. Unchanged: no under-18 logins, human-only decisions, no safeguarding case content in the platform, hosted checkout only, public site cached with no cookies.

## Authentication decisions (9 Dec 2026)

- Sign-in: Google or email and password. Google shares a verified name and email only; no password reaches SAYMHA. A Google identity links to an existing account only when the email matches and is confirmed.
- Email verification is required before restricted actions. Intent (course, membership, volunteering, research) is held server-side and resumed after sign-in, never in a public cookie.
- Redirection: general sign-in goes to My SAYMHA; intent sign-in returns to the original page; expired session returns to the last page after sign-in; staff use a separate sign-in with a second verification step; staff addresses refuse non-staff without revealing detail.
- Sessions end after inactivity; "Keep me signed in" extends this on that device only; account settings can end other sessions. Exact durations are set at build.
- Password reset messages never reveal whether an address is registered. Reset links are single use and time limited.
- No sign-in for under-18s in release one.

## Founder decisions, 9 Dec 2026 (late)
Four-dropdown header kept; Paystack confirmed for phase 4; the constitution will be amended to the three membership categories. The master implementation brief is superseded by earlier discussion where they differ.
