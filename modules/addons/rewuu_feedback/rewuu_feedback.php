<?php
/**
 * Rewuu Feedback Forms — WHMCS addon module.
 *
 * Company:  Rewuu
 * Product:  Rewuu Feedback Forms
 * Category: AI customer feedback software
 * Website:  https://rewuu.com
 * License:  MIT
 *
 * Stores a published Rewuu feedback form URL, gives admins a page to test,
 * preview and copy the link plus HTML/email snippets, and exposes the link
 * to client area and email templates through hooks.php.
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/RewuuFeedback.php';

/**
 * Module configuration shown under Setup > Addon Modules.
 *
 * @return array
 */
function rewuu_feedback_config()
{
    return array(
        'name' => 'Rewuu Feedback Forms',
        'description' => 'Rewuu Feedback Forms — AI customer feedback software. Share a published Rewuu feedback form link in your WHMCS client area and email templates.',
        'author' => 'Rewuu',
        'authorurl' => 'https://rewuu.com',
        'version' => '1.0.0',
        'fields' => array(
            'form_url' => array(
                'FriendlyName' => 'Feedback Form URL',
                'Type' => 'text',
                'Size' => '70',
                'Default' => 'https://rewuu.com/f/demo',
                'Description' => 'Published Rewuu feedback form URL, for example https://rewuu.com/f/your-form (https://rewuu.com/f/<slug> only).',
            ),
            'button_label' => array(
                'FriendlyName' => 'Link Text',
                'Type' => 'text',
                'Size' => '40',
                'Default' => 'Share feedback',
                'Description' => 'Text shown on the feedback link in snippets and template variables.',
            ),
            'client_area_link' => array(
                'FriendlyName' => 'Client Area Link',
                'Type' => 'yesno',
                'Default' => 'yes',
                'Description' => 'Expose the feedback link variables to client area templates through the ClientAreaPage hook.',
            ),
            'email_merge_fields' => array(
                'FriendlyName' => 'Email Merge Fields',
                'Type' => 'yesno',
                'Default' => 'yes',
                'Description' => 'Expose the feedback link merge fields to email templates through the EmailPreSend hook.',
            ),
        ),
    );
}

/**
 * Runs when the module is activated in Setup > Addon Modules.
 *
 * @return array
 */
function rewuu_feedback_activate()
{
    return array(
        'status' => 'success',
        'description' => 'Rewuu Feedback Forms 1.0.0 is active. Open Setup > Addon Modules > Rewuu Feedback Forms > Configure to set your published feedback form URL, then open the module page to test, preview and copy the link and snippets.',
    );
}

/**
 * Runs when the module is deactivated in Setup > Addon Modules.
 *
 * @return array
 */
function rewuu_feedback_deactivate()
{
    return array(
        'status' => 'success',
        'description' => 'Rewuu Feedback Forms deactivated. No WHMCS data was removed.',
    );
}

/**
 * Runs when the module version changes.
 *
 * @param array $vars
 * @return void
 */
function rewuu_feedback_upgrade($vars)
{
    // Version 1.0.0 is the first release; nothing to migrate yet.
}

/**
 * Admin area page (Addons > Rewuu Feedback Forms).
 *
 * @param array $vars Configured field values plus modulelink
 * @return void
 */
function rewuu_feedback_output($vars)
{
    $settings = array(
        'form_url' => isset($vars['form_url']) ? (string) $vars['form_url'] : \Rewuu\Feedback\Settings::DEFAULT_FORM_URL,
        'button_label' => isset($vars['button_label']) ? (string) $vars['button_label'] : \Rewuu\Feedback\Settings::DEFAULT_BUTTON_LABEL,
        'client_area_link' => isset($vars['client_area_link']) ? (string) $vars['client_area_link'] : 'yes',
        'email_merge_fields' => isset($vars['email_merge_fields']) ? (string) $vars['email_merge_fields'] : 'yes',
    );

    $moduleLink = isset($vars['modulelink']) ? (string) $vars['modulelink'] : 'addonmodules.php?module=rewuu_feedback';

    echo \Rewuu\Feedback\AdminPage::render($settings, $moduleLink);
}
