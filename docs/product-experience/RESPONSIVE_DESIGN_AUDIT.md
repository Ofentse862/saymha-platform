# Responsive audit

Automated Chromium run at 320, 375, 390, 430, 768, 1024, 1280, 1366, 1440 and 1920 px over fourteen pages (home, hub and filter, opportunity detail, editorial, fellowships, chapters, Open Learning and both collections, programmes, learning, participation). Result: no horizontal overflow, one `h1` on every page, no script errors. The only non-200 response was a deliberately wrong cohort id.

New grids collapse 3, 2, 1 columns at 1024 and 640. Screenshots at 375 and 1440 were reviewed. Tables were not part of the new pages; admin tables were not re-audited, and the existing mobile header (menu button below the logo) was left as it was.
