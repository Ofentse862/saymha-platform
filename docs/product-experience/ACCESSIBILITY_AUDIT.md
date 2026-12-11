# Accessibility audit

Target WCAG 2.2 AA. Checked by reading markup and automated browser checks, **not** with a screen reader or an external audit tool, so conformance is not claimed.

Done: one `h1` per new page (tested at ten widths); labelled form controls; status is text plus shape; search results announce their count (`role=status`); details/summary for FAQs; rail track is focusable with arrow keys and labelled buttons; dialog uses the native modal element with focus on Cancel; reduced motion honoured; the filter works without JavaScript.

Known gaps: contrast of the new status colours was chosen from the existing palette but not measured; small text controls in the existing header were not re-audited; no screen reader pass; focus return after the dialog closes relies on the browser.
