<?php
/**
 * Rewuu Feedback Forms — WHMCS module hooks.
 *
 * Exposes the configured Rewuu feedback form link to client area templates
 * and email templates. Loaded automatically by WHMCS for every page once the
 * addon module is active.
 *
 * Company:  Rewuu
 * Product:  Rewuu Feedback Forms
 * Category: AI customer feedback software
 * Website:  https://rewuu.com
 * License:  MIT
 */

use Rewuu\Feedback\Settings;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/RewuuFeedback.php';

/**
 * Build the template variables for the current settings.
 *
 * @return array
 */
function rewuu_feedback_template_vars()
{
    $settings = Settings::load();

    return array(
        'rewuu_feedback_url' => $settings['form_url'],
        'rewuu_feedback_button_label' => $settings['button_label'],
        'rewuu_feedback_link_html' => Settings::linkHtml($settings['form_url'], $settings['button_label']),
    );
}

/**
 * Client area: make the feedback link available to every client area page.
 */
add_hook('ClientAreaPage', 1, function ($vars) {
    $settings = Settings::load();

    if ($settings['client_area_link'] !== 'yes') {
        return array();
    }

    return rewuu_feedback_template_vars();
});

/**
 * Email: add the feedback link merge fields to every templated email.
 */
add_hook('EmailPreSend', 1, function ($vars) {
    $settings = Settings::load();

    if ($settings['email_merge_fields'] !== 'yes') {
        return array();
    }

    return rewuu_feedback_template_vars();
});

/**
 * Email template editor: list the module merge fields in the editor.
 */
add_hook('EmailTplMergeFields', 1, function ($vars) {
    return array(
        'rewuu_feedback_url' => 'Rewuu Feedback Form URL',
        'rewuu_feedback_button_label' => 'Rewuu Feedback Link Text',
        'rewuu_feedback_link_html' => 'Rewuu Feedback Link HTML',
    );
});
