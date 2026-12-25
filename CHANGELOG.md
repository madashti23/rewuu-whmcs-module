# Changelog

## 1.0.0 — 2026-12-26

- Initial release of the **Rewuu Feedback Forms** WHMCS addon module.
- Stores a published feedback form URL (`https://rewuu.com/f/<slug>`) with
  strict validation.
- Admin page with test link, inline preview, copy-link button and HTML /
  email snippets.
- `ClientAreaPage` hook exposes `rewuu_feedback_url`,
  `rewuu_feedback_button_label` and `rewuu_feedback_link_html` to client area
  templates.
- `EmailPreSend` and `EmailTplMergeFields` hooks expose the link as email
  merge fields.
- MIT license.
