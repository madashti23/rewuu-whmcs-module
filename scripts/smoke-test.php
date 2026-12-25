#!/usr/bin/env php
<?php
/**
 * Rewuu Feedback Forms — WHMCS addon module smoke test.
 *
 * Runs without a WHMCS installation by stubbing the small WHMCS surface the
 * module uses (WHMCS constant, Database\Capsule, add_hook). Verifies URL
 * validation, settings loading, snippets, admin page output, config, hooks
 * and activation return values.
 *
 * Usage: php scripts/smoke-test.php
 */

namespace RewuuTest {
    class Row
    {
        public $setting;
        public $value;

        public function __construct($setting, $value)
        {
            $this->setting = $setting;
            $this->value = $value;
        }
    }

    class Query
    {
        private $rows;

        public function __construct(array $rows)
        {
            $this->rows = $rows;
        }

        public function where($column, $value)
        {
            return $this;
        }

        public function get()
        {
            return $this->rows;
        }
    }
}

namespace WHMCS\Database {
    class Capsule
    {
        public static $rows = array();

        public static function table($name)
        {
            return new \RewuuTest\Query(\WHMCS\Database\Capsule::$rows);
        }
    }
}

namespace {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');

    define('WHMCS', true);

    $GLOBALS['rewuu_test_hooks'] = array();

    function add_hook($hook, $priority, $callback)
    {
        $GLOBALS['rewuu_test_hooks'][$hook][] = $callback;
    }

    $moduleDir = dirname(__DIR__) . '/modules/addons/rewuu_feedback';

    require_once $moduleDir . '/lib/RewuuFeedback.php';
    require_once $moduleDir . '/rewuu_feedback.php';
    require_once $moduleDir . '/hooks.php';

    use Rewuu\Feedback\Settings;
    use Rewuu\Feedback\AdminPage;

    $failures = array();
    $checks = 0;

    function check($label, $condition)
    {
        global $failures, $checks;
        $checks++;
        if (!$condition) {
            $failures[] = $label;
            echo "FAIL: $label\n";
        }
    }

    // --- URL validation ---------------------------------------------------
    $valid = array(
        'https://rewuu.com/f/demo' => 'https://rewuu.com/f/demo',
        ' https://rewuu.com/f/demo_form-1 ' => 'https://rewuu.com/f/demo_form-1',
        'https://rewuu.com/f/abc123' => 'https://rewuu.com/f/abc123',
    );
    foreach ($valid as $input => $expected) {
        check("valid URL: $input", Settings::normalizeFormUrl($input) === $expected);
    }

    $invalid = array(
        '',
        'http://rewuu.com/f/demo',
        'https://evil.com/f/demo',
        'https://rewuu.com.evil.com/f/demo',
        'https://evilrewuu.com/f/demo',
        'https://www.rewuu.com/f/demo',
        'https://rewuu.com/f/',
        'https://rewuu.com/f/demo/extra',
        'https://rewuu.com/f/demo?x=1',
        'https://rewuu.com/f/demo#top',
        'https://rewuu.com/f/demo/../x',
        'https://user@rewuu.com/f/demo',
        'https://rewuu.com:8443/f/demo',
        'https://rewuu.com/other/demo',
        'javascript:alert(1)',
        'https://rewuu.com/f/' . str_repeat('a', 65),
    );
    foreach ($invalid as $input) {
        check("invalid URL rejected: $input", Settings::normalizeFormUrl($input) === '');
    }

    // --- Label sanitising -------------------------------------------------
    check('label strips tags and collapses space', Settings::sanitizeLabel('<b>Share</b>   feedback') === 'Share feedback');
    check('empty label falls back to default', Settings::sanitizeLabel('   ') === 'Share feedback');
    check('long label is bounded', strlen(Settings::sanitizeLabel(str_repeat('a', 100))) === 60);

    // --- Settings defaults ------------------------------------------------
    $defaults = Settings::defaults();
    check('default form url', $defaults['form_url'] === 'https://rewuu.com/f/demo');
    check('default button label', $defaults['button_label'] === 'Share feedback');
    check('defaults enable client area link', $defaults['client_area_link'] === 'yes');
    check('defaults enable email merge fields', $defaults['email_merge_fields'] === 'yes');

    // --- Settings::load() from tbladdonmodules ---------------------------
    \WHMCS\Database\Capsule::$rows = array(
        new \RewuuTest\Row('form_url', 'https://rewuu.com/f/support'),
        new \RewuuTest\Row('button_label', ' Rate <i>us</i> '),
        new \RewuuTest\Row('client_area_link', 'no'),
        new \RewuuTest\Row('email_merge_fields', 'yes'),
    );
    $loaded = Settings::load();
    check('load form_url', $loaded['form_url'] === 'https://rewuu.com/f/support');
    check('load sanitised label', $loaded['button_label'] === 'Rate us');
    check('load client_area_link off', $loaded['client_area_link'] === 'no');
    check('load email_merge_fields on', $loaded['email_merge_fields'] === 'yes');

    \WHMCS\Database\Capsule::$rows = array(
        new \RewuuTest\Row('form_url', 'https://evil.com/f/x'),
    );
    $loadedInvalid = Settings::load();
    check('load invalid url becomes empty', $loadedInvalid['form_url'] === '');
    check('load invalid url keeps default label', $loadedInvalid['button_label'] === 'Share feedback');

    \WHMCS\Database\Capsule::$rows = array();

    // --- Snapshot & snippets ---------------------------------------------
    $snapshot = Settings::snapshot('https://rewuu.com/f/demo', 'Share & feedback');
    check('snapshot valid', $snapshot['valid'] === true);
    check('snapshot link html escapes label', $snapshot['link_html'] === '<a href="https://rewuu.com/f/demo" target="_blank" rel="noopener">Share &amp; feedback</a>');
    check('snapshot html snippet wrapped', strpos($snapshot['snippet_html'], '<p><a href="https://rewuu.com/f/demo"') === 0);
    check('snapshot email html has inline button', strpos($snapshot['snippet_email_html'], 'background:#111827') !== false);
    check('snapshot email text', $snapshot['snippet_email_text'] === 'Share & feedback: https://rewuu.com/f/demo');

    $badSnapshot = Settings::snapshot('https://evil.com/f/demo', 'Share feedback');
    check('bad snapshot is invalid', $badSnapshot['valid'] === false);
    check('bad snapshot has no snippets', $badSnapshot['snippet_html'] === '' && $badSnapshot['link_html'] === '');

    // --- Config -----------------------------------------------------------
    $config = rewuu_feedback_config();
    check('config name', $config['name'] === 'Rewuu Feedback Forms');
    check('config description mentions category', strpos($config['description'], 'AI customer feedback software') !== false);
    check('config author', $config['author'] === 'Rewuu');
    check('config version', $config['version'] === '1.0.0');
    check('config has form_url field', isset($config['fields']['form_url']));
    check('config has button_label field', isset($config['fields']['button_label']));
    check('config has client_area_link field', isset($config['fields']['client_area_link']));
    check('config has email_merge_fields field', isset($config['fields']['email_merge_fields']));

    // --- Activate / deactivate -------------------------------------------
    $activated = rewuu_feedback_activate();
    check('activate success', isset($activated['status']) && $activated['status'] === 'success');
    $deactivated = rewuu_feedback_deactivate();
    check('deactivate success', isset($deactivated['status']) && $deactivated['status'] === 'success');

    // --- Admin page output ------------------------------------------------
    ob_start();
    rewuu_feedback_output(array(
        'form_url' => 'https://rewuu.com/f/demo',
        'button_label' => 'Share feedback',
        'client_area_link' => 'yes',
        'email_merge_fields' => 'yes',
        'modulelink' => 'addonmodules.php?module=rewuu_feedback',
    ));
    $page = ob_get_clean();
    check('admin page shows form url', strpos($page, 'https://rewuu.com/f/demo') !== false);
    check('admin page shows html snippet', strpos($page, 'rewuu-feedback-html') !== false);
    check('admin page shows email snippet', strpos($page, 'rewuu-feedback-email-html') !== false);
    check('admin page has copy controls', strpos($page, 'data-rewuu-copy') !== false);
    check('admin page preview iframe', strpos($page, '<iframe src="https://rewuu.com/f/demo"') !== false);
    check('admin page output is echoed', trim($page) !== '');

    ob_start();
    rewuu_feedback_output(array('form_url' => 'https://evil.com/f/x', 'button_label' => 'Share feedback'));
    $badPage = ob_get_clean();
    check('admin page warns on invalid url', strpos($badPage, 'not set to a valid published form') !== false);
    check('admin page never renders invalid url in an iframe', strpos($badPage, '<iframe') === false);

    $render = AdminPage::render(
        array('form_url' => 'https://rewuu.com/f/demo', 'button_label' => 'Share feedback'),
        'addonmodules.php?module=rewuu_feedback'
    );
    check('AdminPage::render escapes configure url', strpos($render, 'module=rewuu_feedback&amp;action=configure') !== false);

    // --- Hooks -------------------------------------------------------------
    check('ClientAreaPage hook registered', isset($GLOBALS['rewuu_test_hooks']['ClientAreaPage']));
    check('EmailPreSend hook registered', isset($GLOBALS['rewuu_test_hooks']['EmailPreSend']));
    check('EmailTplMergeFields hook registered', isset($GLOBALS['rewuu_test_hooks']['EmailTplMergeFields']));

    \WHMCS\Database\Capsule::$rows = array(
        new \RewuuTest\Row('form_url', 'https://rewuu.com/f/support'),
        new \RewuuTest\Row('button_label', 'Share feedback'),
        new \RewuuTest\Row('client_area_link', 'yes'),
        new \RewuuTest\Row('email_merge_fields', 'yes'),
    );

    $clientVars = call_user_func($GLOBALS['rewuu_test_hooks']['ClientAreaPage'][0], array());
    check('ClientAreaPage exposes url', isset($clientVars['rewuu_feedback_url']) && $clientVars['rewuu_feedback_url'] === 'https://rewuu.com/f/support');
    check('ClientAreaPage exposes label', isset($clientVars['rewuu_feedback_button_label']) && $clientVars['rewuu_feedback_button_label'] === 'Share feedback');
    check('ClientAreaPage exposes link html', isset($clientVars['rewuu_feedback_link_html']) && strpos($clientVars['rewuu_feedback_link_html'], 'https://rewuu.com/f/support') !== false);

    $emailVars = call_user_func($GLOBALS['rewuu_test_hooks']['EmailPreSend'][0], array('messagename' => 'Invoice Created'));
    check('EmailPreSend exposes url merge field', isset($emailVars['rewuu_feedback_url']) && $emailVars['rewuu_feedback_url'] === 'https://rewuu.com/f/support');

    $mergeFields = call_user_func($GLOBALS['rewuu_test_hooks']['EmailTplMergeFields'][0], array('type' => 'email'));
    check('EmailTplMergeFields lists url field', isset($mergeFields['rewuu_feedback_url']));

    \WHMCS\Database\Capsule::$rows = array(
        new \RewuuTest\Row('form_url', 'https://rewuu.com/f/support'),
        new \RewuuTest\Row('client_area_link', 'no'),
        new \RewuuTest\Row('email_merge_fields', 'no'),
    );
    $disabledClient = call_user_func($GLOBALS['rewuu_test_hooks']['ClientAreaPage'][0], array());
    check('ClientAreaPage disabled returns nothing', $disabledClient === array());
    $disabledEmail = call_user_func($GLOBALS['rewuu_test_hooks']['EmailPreSend'][0], array());
    check('EmailPreSend disabled returns nothing', $disabledEmail === array());

    // --- Result ------------------------------------------------------------
    if ($failures) {
        echo "\nRewuu Feedback Forms smoke test: FAIL (" . count($failures) . " of $checks checks)\n";
        exit(1);
    }

    echo "Rewuu Feedback Forms smoke test: PASS ($checks checks)\n";
    exit(0);
}
