# Design system

The existing SAYMHA brand system is kept (colours Sun Orange #FCA20C for large shapes only, Leaf Green, Deep Forest #0F3300, Cream #FFF8EC, Ink; Montserrat headings, Source Sans 3 body). Tokens live in `public/css/saymha.css` (`:root`). This work adds `public/css/experience.css`, which reuses those tokens and adds:

- Motion tokens: `--ease`, `--t-fast` (.15s), `--t-med` (.35s), `--t-slow` (.7s), `--rv-shift`.
- Status indicator `.x-status` (Open, Upcoming, Closed, Archived). Colour is never the only signal: each carries a text label and a dot, and Archived is dashed.
- `.x-illus` label for illustrative records.
- Filter bar `.x-filter`, result grid `.x-grid`, opportunity card `.x-opp`, key facts `.x-facts`, FAQ disclosure `.x-faq`, steps `.x-steps`, numbered types `.x-types`, rail `.x-rail`, confirmation dialog `.x-dialog`.
- Breakpoints 1024 and 640 for the new components.

Reusable Blade partials: `hub/_opp-card`, `hub/_status`. Not yet extracted into components: page header, empty state and section header repeat markup (see OUTSTANDING_WORK.md).
