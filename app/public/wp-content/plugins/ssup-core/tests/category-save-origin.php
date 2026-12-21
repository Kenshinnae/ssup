<?php
/** Local HTTP regression: use the rendered form action on both the normal URL and an alternate port. */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local WP-CLI only.'); }
$origins = array_unique(array_merge([untrailingslashit(home_url())], $args));
$checks = 0;
$assert = function ($ok, $message) use (&$checks) { if (!$ok) { throw new RuntimeException($message); } $checks++; };
$origin_of = function ($url) { $p = wp_parse_url($url); return $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : ''); };
$admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
$admin_id = (int) $admins[0];
$sessions = WP_Session_Tokens::get_instance($admin_id);
$token = $sessions->create(time() + 300);
$cookies = [
    new WP_Http_Cookie(['name' => AUTH_COOKIE, 'value' => wp_generate_auth_cookie($admin_id, time() + 300, 'auth', $token)]),
    new WP_Http_Cookie(['name' => LOGGED_IN_COOKIE, 'value' => wp_generate_auth_cookie($admin_id, time() + 300, 'logged_in', $token)]),
];
$load = function ($origin) use ($cookies, $assert, $origin_of) {
    $url = $origin . wp_make_link_relative(admin_url('edit.php?post_type=ssup_ingredient&page=ssup-finder-categories'));
    $response = wp_remote_get($url, ['cookies' => $cookies, 'timeout' => 15, 'redirection' => 0]);
    $code = wp_remote_retrieve_response_code($response);
    $detail = is_wp_error($response) ? $response->get_error_message() : 'HTTP ' . $code . ' ' . wp_remote_retrieve_header($response, 'location');
    $assert($code === 200, 'Manager loads on ' . $origin . ': ' . $detail);
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . wp_remote_retrieve_body($response));
    $xpath = new DOMXPath($dom);
    $form = $xpath->query('//form[@id="ssup-category-editor"]')->item(0);
    $assert($form !== null, 'Authenticated page renders the category form');
    $endpoint = WP_Http::make_absolute_url($form->getAttribute('action'), $url);
    $assert($origin_of($endpoint) === $origin_of($url), 'Save preserves the actual page origin including its port');
    $nonce = $xpath->query('.//input[@name="_wpnonce"]', $form)->item(0)->getAttribute('value');
    $state = json_decode($xpath->query('//script[@id="ssup-editor-state"]')->item(0)->textContent, true);
    $assert(isset($state['revision'], $state['groups']), 'Rendered editor contains a valid snapshot');
    return [$endpoint, $nonce, $state];
};
$post = function ($endpoint, $nonce, $draft, $authenticated = true) use ($cookies) {
    return wp_remote_post($endpoint, ['timeout' => 20, 'redirection' => 0, 'cookies' => $authenticated ? $cookies : [], 'body' => [
        'action' => 'ssup_save_categories', '_wpnonce' => $nonce, 'draft' => wp_json_encode($draft),
    ]]);
};
$save = function ($endpoint, $nonce, $draft) use ($post, $assert) {
    $response = $post($endpoint, $nonce, $draft);
    $json = json_decode(wp_remote_retrieve_body($response), true);
    $assert(wp_remote_retrieve_response_code($response) === 200 && !empty($json['success']), 'Save returns success without redirecting to another origin');
    return $json['data']['state'];
};
$fixture_id = null;
try {
    foreach ($origins as $origin) {
        $assert(wp_parse_url($origin, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST), 'Only this local site is tested');
        [$endpoint, $nonce, $baseline] = $load($origin);
        $response = $post($endpoint, 'invalid', $baseline);
        $assert(wp_remote_retrieve_response_code($response) === 403, 'Invalid nonce still rejected');
        $response = $post($endpoint, $nonce, $baseline, false);
        $json = json_decode(wp_remote_retrieve_body($response), true);
        $assert(wp_remote_retrieve_response_code($response) === 401 && empty($json['success']) && !empty($json['data']['message']), 'Expired login returns a readable JSON error');
        $draft = $baseline;
        $draft['groups'][] = ['id' => 'new-origin-main', 'label' => 'QA Origin Save', 'subgroups' => [
            ['id' => 'new-origin-first', 'label' => 'QA First', 'terms' => [['id' => 'new-origin-term', 'name' => 'QA Origin Option', 'parent' => '0', 'status' => 'ready']]],
            ['id' => 'new-origin-second', 'label' => 'QA Second', 'terms' => []],
        ]];
        $saved = $save($endpoint, $nonce, $draft);
        $fixture = end($saved['groups']);
        $fixture_id = $fixture['id'];
        $assert($fixture['label'] === 'QA Origin Save', 'Fixture created through the form endpoint');
        $term_id = (int) $fixture['subgroups'][0]['terms'][0]['id'];
        $draft = $saved;
        $index = count($draft['groups']) - 1;
        $draft['deleted_subgroups'][] = $fixture['subgroups'][0]['id'];
        array_shift($draft['groups'][$index]['subgroups']);
        $saved = $save($endpoint, $nonce, $draft);
        $assert(count(end($saved['groups'])['subgroups']) === 1 && !get_term($term_id), 'Subgroup deletion and its options persist');
        $draft = $saved;
        array_pop($draft['groups']);
        $draft['deleted_groups'][] = $fixture_id;
        $saved = $save($endpoint, $nonce, $draft);
        $fixture_id = null;
        $assert($saved === $baseline, 'Main deletion restores the original snapshot without changing user categories');
        [, , $reloaded] = $load($origin);
        $assert($reloaded === $baseline, 'A fresh manager page confirms the saved deletion');
    }
} finally {
    // Only remove this test's fixture if an assertion failed midway; never replace the user's schema.
    try {
        if ($fixture_id !== null) {
            [$endpoint, $nonce, $draft] = $load($origin);
            $draft['groups'] = array_values(array_filter($draft['groups'], function ($group) use ($fixture_id) { return $group['id'] !== $fixture_id; }));
            $draft['deleted_groups'][] = $fixture_id;
            $save($endpoint, $nonce, $draft);
        }
    } finally {
        $sessions->destroy($token);
    }
}
WP_CLI::success("Category save origins: {$checks} assertions passed.");
