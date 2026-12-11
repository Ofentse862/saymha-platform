# Information architecture

Four navigation groups (founder decision): About SAYMHA, Our Work, Learning and Research, Participation. See SITE_MAP.md for pages.

## Content model
| Content | Storage | Public route | Admin |
|---|---|---|---|
| Opportunity | `records` type `opportunity` | `/opportunities`, `/opportunities/{id-slug}` | Admin, Opportunities |
| Cohort | type `cohort` | `/fellowships`, `/fellowships/{id-slug}` | Fellowships and cohorts |
| Publication or call | type `publication` | `/editorial`, `/editorial/{id-slug}` | Publications and calls |
| Chapter | type `chapter` | `/chapters` (all nine provinces always shown) | Chapters |
| Programme | type `programme` (new status, activities and participation fields) | `/programmes` pages | Programmes |
| Course | `courses`, new `collection` and `level` columns | `/oli/{collection}`, `/course-N` | Learning |
| Application | `applications`, kinds membership, volunteer, research, editorial, fellowship | `/apply/{kind}?for={record}` | Applications |

Only records with the published state are visible. A record's opportunity status (Open, Upcoming, Closed, Archived) is separate from its published state, and an Open call past its deadline displays as Closed without anyone editing it.

## Relationships
An application made from a call stores the call's record id (`data.for`). Reviewers and applicants see what it was for. Related opportunities are chosen by shared category and programme.
