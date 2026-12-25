<?php
/**
 * Rewuu Feedback Forms — WHMCS addon module library.
 *
 * Company:  Rewuu
 * Product:  Rewuu Feedback Forms
 * Category: AI customer feedback software
 * Website:  https://rewuu.com
 * License:  MIT
 *
 * @package Rewuu\Feedback
 */

namespace Rewuu\Feedback;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

/**
 * Reads and validates the module settings and builds link snippets.
 */
class Settings
{
    /** Addon module key (tbladdonmodules.module). */
    const MODULE = 'rewuu_feedback';

    /** Default published feedback form URL. */
    const DEFAULT_FORM_URL = 'https://rewuu.com/f/demo';

    /** Default text for the feedback link. */
    const DEFAULT_BUTTON_LABEL = 'Share feedback';

    /** Maximum length of the link text. */
    const MAX_LABEL_LENGTH = 60;

    /**
     * Default values for every setting.
     *
     * @return array
     */
    public static function defaults()
    {
        return array(
            'form_url' => self::DEFAULT_FORM_URL,
            'button_label' => self::DEFAULT_BUTTON_LABEL,
            'client_area_link' => 'yes',
            'email_merge_fields' => 'yes',
        );
    }

    /**
     * Load the saved settings (from tbladdonmodules) merged over the defaults.
     *
     * @return array
     */
    public static function load()
    {
        $settings = self::defaults();
        $stored = self::stored();

        foreach (array_keys($settings) as $key) {
            if (array_key_exists($key, $stored)) {
                $settings[$key] = (string) $stored[$key];
            }
        }

        $settings['form_url'] = self::normalizeFormUrl($settings['form_url']);
        $settings['button_label'] = self::sanitizeLabel($settings['button_label']);
        $settings['client_area_link'] = self::isEnabled($settings['client_area_link']) ? 'yes' : 'no';
        $settings['email_merge_fields'] = self::isEnabled($settings['email_merge_fields']) ? 'yes' : 'no';

        return $settings;
    }

    /**
     * Read the raw module settings from the WHMCS database.
     *
     * @return array
     */
    private static function stored()
    {
        $out = array();

        if (!class_exists('\WHMCS\Database\Capsule')) {
            return $out;
        }

        try {
            $rows = \WHMCS\Database\Capsule::table('tbladdonmodules')
                ->where('module', self::MODULE)
                ->get();

            foreach ($rows as $row) {
                if (isset($row->setting)) {
                    $out[(string) $row->setting] = isset($row->value) ? (string) $row->value : '';
                }
            }
        } catch (\Exception $e) {
            return array();
        }

        return $out;
    }

    /**
     * Normalize a published Rewuu feedback form URL.
     *
     * Accepts only https://rewuu.com/f/<slug> (slug: letters, digits, "-", "_").
     * Returns an empty string for anything else.
     *
     * @param string $url
     * @return string
     */
    public static function normalizeFormUrl($url)
    {
        if (!is_string($url)) {
            return '';
        }

        $url = trim($url);
        if ($url === '' || strlen($url) > 300) {
            return '';
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return '';
        }

        if (!isset($parts['scheme']) || strtolower($parts['scheme']) !== 'https') {
            return '';
        }
        if (!isset($parts['host']) || strtolower($parts['host']) !== 'rewuu.com') {
            return '';
        }
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return '';
        }
        if (isset($parts['query']) || isset($parts['fragment'])) {
            return '';
        }
        if (!isset($parts['path']) || !preg_match('#^/f/[A-Za-z0-9_-]{1,64}$#', $parts['path'])) {
            return '';
        }

        return 'https://rewuu.com' . $parts['path'];
    }

    /**
     * Whether a value is a valid published feedback form URL.
     *
     * @param string $url
     * @return bool
     */
    public static function isValidFormUrl($url)
    {
        return self::normalizeFormUrl($url) !== '';
    }

    /**
     * Clean up the link text: plain text only, single-line, bounded length.
     *
     * @param string $label
     * @return string
     */
    public static function sanitizeLabel($label)
    {
        if (!is_string($label)) {
            return self::DEFAULT_BUTTON_LABEL;
        }

        $label = strip_tags($label);
        $label = preg_replace('/\s+/', ' ', $label);
        $label = trim($label);

        if ($label === '') {
            return self::DEFAULT_BUTTON_LABEL;
        }

        if (function_exists('mb_substr')) {
            return mb_substr($label, 0, self::MAX_LABEL_LENGTH, 'UTF-8');
        }

        return substr($label, 0, self::MAX_LABEL_LENGTH);
    }

    /**
     * Interpret a yes/no setting value.
     *
     * @param string $value
     * @return bool
     */
    public static function isEnabled($value)
    {
        if (!is_string($value) && !is_int($value)) {
            return false;
        }

        return in_array(strtolower(trim((string) $value)), array('yes', 'on', '1', 'true'), true);
    }

    /**
     * Escape a value for HTML output.
     *
     * @param string $value
     * @return string
     */
    public static function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Snapshot of the configured form: valid URL plus all ready-to-paste snippets.
     *
     * @param string $formUrl
     * @param string $label
     * @return array
     */
    public static function snapshot($formUrl, $label)
    {
        $url = self::normalizeFormUrl($formUrl);
        $text = self::sanitizeLabel($label);

        $snapshot = array(
            'valid' => $url !== '',
            'form_url' => $url,
            'button_label' => $text,
            'link_html' => '',
            'snippet_html' => '',
            'snippet_email_html' => '',
            'snippet_email_text' => '',
        );

        if ($url === '') {
            return $snapshot;
        }

        $href = self::esc($url);
        $safeText = self::esc($text);

        $snapshot['link_html'] = '<a href="' . $href . '" target="_blank" rel="noopener">' . $safeText . '</a>';

        $snapshot['snippet_html'] = '<p><a href="' . $href . '" target="_blank" rel="noopener">' . $safeText . '</a></p>';

        $snapshot['snippet_email_html'] = '<p style="margin:0 0 16px 0;">'
            . '<a href="' . $href . '" target="_blank" rel="noopener" '
            . 'style="display:inline-block;padding:10px 18px;background:#111827;color:#ffffff;'
            . 'text-decoration:none;border-radius:6px;font-family:Arial,Helvetica,sans-serif;'
            . 'font-size:14px;">' . $safeText . '</a></p>';

        $snapshot['snippet_email_text'] = $text . ': ' . $url;

        return $snapshot;
    }

    /**
     * HTML anchor for the configured feedback form (empty when the URL is invalid).
     *
     * @param string $formUrl
     * @param string $label
     * @return string
     */
    public static function linkHtml($formUrl, $label)
    {
        $snapshot = self::snapshot($formUrl, $label);

        return $snapshot['link_html'];
    }
}

/**
 * Renders the module page inside the WHMCS admin area.
 */
class AdminPage
{
    /**
     * Build the admin page HTML.
     *
     * @param array  $settings   form_url, button_label, client_area_link, email_merge_fields
     * @param string $moduleLink addonmodules.php?module=rewuu_feedback
     * @return string
     */
    public static function render(array $settings, $moduleLink)
    {
        $snapshot = Settings::snapshot(
            isset($settings['form_url']) ? $settings['form_url'] : '',
            isset($settings['button_label']) ? $settings['button_label'] : ''
        );

        $moduleLink = (string) $moduleLink;
        $configureUrl = $moduleLink . '&action=configure';

        $html = '';

        if (!$snapshot['valid']) {
            $html .= '<div class="alert alert-warning" role="alert">'
                . '<strong>Feedback Form URL is not set to a valid published form.</strong> '
                . 'Open <a href="' . Settings::esc($configureUrl) . '">Configure</a> and enter a URL in the form '
                . '<code>https://rewuu.com/f/&lt;slug&gt;</code> (letters, digits, <code>-</code> and <code>_</code> only).'
                . '</div>';
        }

        $html .= '<div class="panel panel-default">';
        $html .= '<div class="panel-heading"><strong>Rewuu Feedback Forms</strong> '
            . '<span class="text-muted">v1.0.0</span></div>';
        $html .= '<div class="panel-body">';

        $html .= '<p>This module shares a published <strong>Rewuu Feedback Forms</strong> link with your WHMCS '
            . 'client area and email templates. Set the form URL under '
            . '<a href="' . Settings::esc($configureUrl) . '">Configure</a>, then use the buttons below to test the '
            . 'link, preview the form and copy ready-to-paste snippets.</p>';

        $html .= '<h4>Current feedback link</h4>';

        if ($snapshot['valid']) {
            $html .= '<div class="form-group">';
            $html .= '<div class="input-group" style="max-width:640px;">';
            $html .= '<input type="text" class="form-control" id="rewuu-feedback-url" readonly value="'
                . Settings::esc($snapshot['form_url']) . '" aria-label="Feedback form URL">';
            $html .= '<span class="input-group-btn">';
            $html .= '<button type="button" class="btn btn-default" data-rewuu-copy="rewuu-feedback-url">Copy link</button>';
            $html .= '<a class="btn btn-primary" href="' . Settings::esc($snapshot['form_url'])
                . '" target="_blank" rel="noopener">Open / test</a>';
            $html .= '</span>';
            $html .= '</div>';
            $html .= '</div>';

            $html .= '<p class="text-muted">Link text: <strong>' . Settings::esc($snapshot['button_label']) . '</strong></p>';

            $html .= '<h4>Test another form URL</h4>';
            $html .= '<div class="form-group">';
            $html .= '<div class="input-group" style="max-width:640px;">';
            $html .= '<input type="text" class="form-control" id="rewuu-feedback-test-input" '
                . 'value="' . Settings::esc($snapshot['form_url']) . '" '
                . 'placeholder="https://rewuu.com/f/your-form" aria-label="Form URL to test">';
            $html .= '<span class="input-group-btn">';
            $html .= '<button type="button" class="btn btn-default" id="rewuu-feedback-test-open">Open test link</button>';
            $html .= '</span>';
            $html .= '</div>';
            $html .= '<span class="help-block" id="rewuu-feedback-test-help">Only https://rewuu.com/f/&lt;slug&gt; '
                . 'addresses are opened.</span>';
            $html .= '</div>';

            $html .= '<h4>Preview</h4>';
            $html .= '<div style="border:1px solid #ddd;border-radius:4px;overflow:hidden;max-width:760px;">'
                . '<iframe src="' . Settings::esc($snapshot['form_url'])
                . '" title="Rewuu Feedback Forms preview" '
                . 'style="display:block;width:100%;height:360px;border:0;" loading="lazy"></iframe>'
                . '</div>';
            $html .= '<p class="text-muted">If the preview area stays empty, this form cannot be embedded in an '
                . 'iframe here &mdash; use <em>Open / test</em> instead.</p>';

            $html .= '<h4>Ready-to-paste snippets</h4>';

            $html .= '<label for="rewuu-feedback-html">HTML link snippet</label>';
            $html .= '<div class="input-group" style="max-width:760px;margin-bottom:14px;">';
            $html .= '<textarea class="form-control" id="rewuu-feedback-html" rows="2" readonly>'
                . Settings::esc($snapshot['snippet_html']) . '</textarea>';
            $html .= '<span class="input-group-btn">'
                . '<button type="button" class="btn btn-default" data-rewuu-copy="rewuu-feedback-html">Copy</button>'
                . '</span>';
            $html .= '</div>';

            $html .= '<label for="rewuu-feedback-email-html">Email HTML snippet</label>';
            $html .= '<div class="input-group" style="max-width:760px;margin-bottom:14px;">';
            $html .= '<textarea class="form-control" id="rewuu-feedback-email-html" rows="3" readonly>'
                . Settings::esc($snapshot['snippet_email_html']) . '</textarea>';
            $html .= '<span class="input-group-btn">'
                . '<button type="button" class="btn btn-default" data-rewuu-copy="rewuu-feedback-email-html">Copy</button>'
                . '</span>';
            $html .= '</div>';

            $html .= '<label for="rewuu-feedback-email-text">Email plain-text snippet</label>';
            $html .= '<div class="input-group" style="max-width:760px;margin-bottom:14px;">';
            $html .= '<textarea class="form-control" id="rewuu-feedback-email-text" rows="2" readonly>'
                . Settings::esc($snapshot['snippet_email_text']) . '</textarea>';
            $html .= '<span class="input-group-btn">'
                . '<button type="button" class="btn btn-default" data-rewuu-copy="rewuu-feedback-email-text">Copy</button>'
                . '</span>';
            $html .= '</div>';
        } else {
            $html .= '<p class="text-muted">No valid feedback form URL is configured yet.</p>';
        }

        $html .= '<h4>Template variables from the module hooks</h4>';
        $html .= '<ul>';
        $html .= '<li><code>{$rewuu_feedback_url}</code> &mdash; the published feedback form URL.</li>';
        $html .= '<li><code>{$rewuu_feedback_button_label}</code> &mdash; the configured link text.</li>';
        $html .= '<li><code>{$rewuu_feedback_link_html}</code> &mdash; a plain HTML anchor for the form.</li>';
        $html .= '</ul>';
        $html .= '<p class="text-muted">Client area templates receive these when <em>Client Area Link</em> is enabled. '
            . 'Email templates receive them as merge fields when <em>Email Merge Fields</em> is enabled '
            . '(see <em>Setup &gt; Email Templates &gt; Email Merge Fields</em>).</p>';

        $html .= '</div></div>';

        $html .= self::script();

        return $html;
    }

    /**
     * Small inline script for the copy buttons and the test link.
     *
     * @return string
     */
    private static function script()
    {
        return <<<'HTML'
<script>
(function () {
  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    var area = document.createElement('textarea');
    area.value = text;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    try {
      document.execCommand('copy');
    } catch (ignore) {}
    document.body.removeChild(area);
    return Promise.resolve();
  }

  var buttons = document.querySelectorAll('[data-rewuu-copy]');
  for (var i = 0; i < buttons.length; i++) {
    buttons[i].addEventListener('click', function () {
      var target = document.getElementById(this.getAttribute('data-rewuu-copy'));
      if (!target) {
        return;
      }
      var text = target.value || target.textContent || '';
      copyText(text).then(function () {
        var button = this;
        var original = button.textContent;
        button.textContent = 'Copied';
        setTimeout(function () {
          button.textContent = original;
        }, 1500);
      }.bind(this));
    });
  }

  var testButton = document.getElementById('rewuu-feedback-test-open');
  if (testButton) {
    testButton.addEventListener('click', function () {
      var input = document.getElementById('rewuu-feedback-test-input');
      var help = document.getElementById('rewuu-feedback-test-help');
      var value = input ? input.value.trim() : '';
      if (!/^https:\/\/rewuu\.com\/f\/[A-Za-z0-9_-]{1,64}$/.test(value)) {
        if (help) {
          help.textContent = 'Enter a URL in the form https://rewuu.com/f/<slug>.';
          help.className = 'help-block text-danger';
        }
        return;
      }
      if (help) {
        help.textContent = 'Only https://rewuu.com/f/<slug> addresses are opened.';
        help.className = 'help-block';
      }
      window.open(value, '_blank', 'noopener');
    });
  }
})();
</script>
HTML;
    }
}
