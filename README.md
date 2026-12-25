# Rewuu Feedback Forms — WHMCS Addon Module (`rewuu_feedback`)

- **Company:** Rewuu
- **Product:** Rewuu Feedback Forms
- **Category:** AI customer feedback software
- **Website:** https://rewuu.com
- **Source & Issues:** https://github.com/madashti23/rewuu-whmcs-module
- **License:** MIT (see `LICENSE`)
- **Version:** 1.0.0

`rewuu_feedback` is a native WHMCS addon module that stores a published
**Rewuu Feedback Forms** URL (`https://rewuu.com/f/<slug>`), gives admins a
page to test, preview and copy the link plus HTML and email snippets, and
exposes the link to client area and email templates through hooks.

## Requirements

- WHMCS 7.7 or later (WHMCS 8.x supported)
- PHP 7.4 or later
- A published Rewuu feedback form URL, for example `https://rewuu.com/f/demo`

No external PHP libraries, no API keys and no outgoing network calls are
needed.

## Installation

1. Copy the module folder so that `modules/addons/rewuu_feedback/` sits in
   your WHMCS root directory (the same level as `configuration.php`), or
   extract `rewuu_feedback-1.0.0.zip` in the WHMCS root directory.
2. In the WHMCS admin area, go to **Setup → Addon Modules**.
3. Find **Rewuu Feedback Forms** and click **Activate**.
4. Click **Configure**, enter your published **Feedback Form URL**
   (`https://rewuu.com/f/<slug>`), choose the link text and save.
5. Under **Admin Role Permissions**, tick the admin roles that may open the
   module page.
6. Open **Addons → Rewuu Feedback Forms** to test, preview and copy the link
   and snippets.

## Configuration

| Setting | Type | Default | Purpose |
| --- | --- | --- | --- |
| Feedback Form URL | text | `https://rewuu.com/f/demo` | Published Rewuu feedback form URL. Only `https://rewuu.com/f/<slug>` is accepted; slug may contain letters, digits, `-` and `_`. |
| Link Text | text | `Share feedback` | Text used on the feedback link in snippets and template variables. |
| Client Area Link | yes/no | yes | When enabled, the `ClientAreaPage` hook exposes the feedback link variables to every client area page. |
| Email Merge Fields | yes/no | yes | When enabled, the `EmailPreSend` hook adds the feedback link merge fields to every templated email. |

The URL is validated on read: any value that is not an
`https://rewuu.com/f/<slug>` address is treated as empty, so an unsafe value
can never be rendered.

## Admin page

**Addons → Rewuu Feedback Forms** shows:

- the current feedback link with **Copy link** and **Open / test** buttons
- a **Test another form URL** field that opens any valid
  `https://rewuu.com/f/<slug>` address in a new tab
- an inline preview of the form
- ready-to-paste snippets: HTML link snippet, email HTML snippet (inline
  styled button) and email plain-text snippet, each with a copy button
- the template variables and merge fields provided by the module hooks

## Hooks and template variables

`hooks.php` is loaded automatically by WHMCS while the module is active. It
registers three hooks:

| Hook | Purpose |
| --- | --- |
| `ClientAreaPage` | Adds the feedback link variables to client area template pages (when **Client Area Link** is enabled). |
| `EmailPreSend` | Adds the feedback link merge fields to templated emails (when **Email Merge Fields** is enabled). |
| `EmailTplMergeFields` | Lists the merge fields in the email template editor. |

Available template variables and email merge fields:

| Name | Value |
| --- | --- |
| `{$rewuu_feedback_url}` | The published feedback form URL. |
| `{$rewuu_feedback_button_label}` | The configured link text. |
| `{$rewuu_feedback_link_html}` | A ready HTML anchor for the form. |

Example usage in a client area template:

```smarty
{if $rewuu_feedback_url}
    <p><a href="{$rewuu_feedback_url}" target="_blank" rel="noopener">{$rewuu_feedback_button_label}</a></p>
{/if}
```

Example usage in an email template:

```smarty
<p>How did we do? <a href="{$rewuu_feedback_url}">{$rewuu_feedback_button_label}</a></p>
```

## Snippets

Given the form URL `https://rewuu.com/f/demo` and link text `Share feedback`:

**HTML link snippet**

```html
<p><a href="https://rewuu.com/f/demo" target="_blank" rel="noopener">Share feedback</a></p>
```

**Email HTML snippet** (inline-styled button for email clients)

```html
<p style="margin:0 0 16px 0;"><a href="https://rewuu.com/f/demo" target="_blank" rel="noopener" style="display:inline-block;padding:10px 18px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-family:Arial,Helvetica,sans-serif;font-size:14px;">Share feedback</a></p>
```

**Email plain-text snippet**

```text
Share feedback: https://rewuu.com/f/demo
```

## Security

- Strict allowlist for the form URL: `https` only, host `rewuu.com` only, no
  credentials or port, no query or fragment, path limited to `/f/<slug>`.
- All output is escaped with `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- The link text is stripped of HTML tags, collapsed to a single line and
  limited to 60 characters.
- The module makes no outgoing network calls and stores no personal data; it
  only saves the four settings in WHMCS `tbladdonmodules`.
- No database tables or schema changes are made during activation or
  deactivation.

## Uninstall

Deactivate the module under **Setup → Addon Modules**. Deactivation removes
no WHMCS data; the saved settings stay in `tbladdonmodules`. Delete the
`modules/addons/rewuu_feedback/` folder to remove the files.

## Development & testing

Run from the repository root:

```bash
# PHP syntax check for every PHP file
find modules scripts -name '*.php' -exec php -l {} \;

# Dependency-free smoke test (stubs WHMCS, 68 checks)
php scripts/smoke-test.php

# Wording contract scan
node scripts/wording-scan.mjs

# Package dist/rewuu_feedback-1.0.0.zip
bash scripts/package.sh
```

## Repository layout

```text
modules/addons/rewuu_feedback/
  rewuu_feedback.php        Module config, activation and admin page
  hooks.php                 Client area and email template hooks
  lib/RewuuFeedback.php     Settings, URL validation, snippets, admin page
scripts/
  smoke-test.php            Dependency-free smoke test
  wording-scan.mjs          Wording contract scan
  package.sh                Builds dist/rewuu_feedback-1.0.0.zip
dist/
  rewuu_feedback-1.0.0.zip  Installable package
```

## Changelog

See `CHANGELOG.md`.
