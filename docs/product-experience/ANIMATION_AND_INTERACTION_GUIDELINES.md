# Animation and interaction (as implemented)

All in `public/css/experience.css` and `public/js/motion.js`, no library.

| Feature | Where | Notes |
|---|---|---|
| Hero entrance | Home | CSS keyframes, staggered, only when motion is allowed |
| Scroll reveals | Pillars, hub grids, editorial types, chapters | IntersectionObserver, staggered by position, content is visible if JavaScript fails |
| Rails | Home opportunities, publications | Native scroll snap (touch, wheel), previous and next buttons, arrow keys on the focused track, "Item n of N" status for screen readers, no automatic movement |
| Reading progress | Opportunity detail | Thin bar |
| Counters | `data-count` support in script | Not used on a page yet |
| Page transitions | All | CSS view transitions, 0.18s, off for reduced motion |
| Confirmations | Forms with `data-confirm` | Accessible modal dialog replaces the browser prompt; focus starts on Cancel |
| Hover and focus | Buttons, cards | Short transitions; focus outlines unchanged |

`prefers-reduced-motion: reduce` removes entrance animation, reveals and transitions; content stays visible. The existing home programme carousel (with Pause) is unchanged. No scroll hijacking.
