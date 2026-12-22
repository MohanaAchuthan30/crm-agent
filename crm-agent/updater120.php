<?php
if (!defined('ABSPATH')) exit;

// CRM updates use a unique Update URI, not the WordPress.org plugin slug.
const CRMA120_URI = 'https://crm-agent.invalid/standalone';
const CRMA120_MAX_ZIP = 6000000;

function crma120_plugin_file() {
    return plugin_basename(__DIR__ . '/crm-agent.php');
}

function crma120_repo($input) {
    if (!is_string($input) || strlen($input) > 200) return '';
    $input = trim($input);
    $input = preg_replace('~^https://github\.com/~i', '', $input);
    $input = rtrim($input, '/');
    if (!preg_match('~^([A-Za-z0-9](?:[A-Za-z0-9-]{0,37}[A-Za-z0-9])?)/([A-Za-z0-9_.-]{1,100})$~D', $input, $m)) return '';
    if (in_array($m[2], ['.', '..'], true) || substr($m[2], -4) === '.git') return '';
    return strtolower($m[1] . '/' . $m[2]);
}

function crma120_configured_repo() {
    return crma120_repo(get_site_option('crma120_github_repo', ''));
}

function crma120_version($tag) {
    if (!is_string($tag) || !preg_match('/^v?((?:0|[1-9][0-9]{0,5})\.(?:0|[1-9][0-9]{0,5})\.(?:0|[1-9][0-9]{0,5}))$/D', $tag, $m)) return '';
    return $m[1];
}

function crma120_asset_name($version) {
    return 'crm-agent-v' . $version . '-standalone.zip';
}

function crma120_parse_release($data, $repo) {
    if (!is_array($data) || ($data['draft'] ?? null) !== false || ($data['prerelease'] ?? null) !== false) return null;
    $tag = $data['tag_name'] ?? '';
    $version = crma120_version($tag);
    if ($version === '' || $repo === '' || !is_array($data['assets'] ?? null) || crma120_repo($repo) !== $repo) return null;
    $name = crma120_asset_name($version);
    $path = '/releases/download/' . $tag . '/' . $name;
    $found = [];
    foreach ($data['assets'] as $asset) {
        if (!is_array($asset) || ($asset['name'] ?? '') !== $name) continue;
        $url = $asset['browser_download_url'] ?? '';
        $digest = $asset['digest'] ?? '';
        $size = $asset['size'] ?? null;
        if (($asset['state'] ?? '') !== 'uploaded' || !is_int($size) || $size < 1 || $size > CRMA120_MAX_ZIP
            || !is_string($digest) || !preg_match('/^sha256:([a-f0-9]{64})$/D', $digest, $hash) || !is_string($url)) return null;
        // Case is insignificant only for the GitHub repository; tag and asset are exact.
        $prefix = 'https://github.com/' . $repo;
        if (strtolower(substr($url, 0, strlen($prefix))) !== $prefix || substr($url, strlen($prefix)) !== $path) return null;
        $found[] = ['version' => $version, 'tag' => $tag, 'package' => $url, 'sha256' => $hash[1], 'size' => $size, 'name' => $name];
    }
    if (count($found) !== 1) return null;
    $found[0]['url'] = 'https://github.com/' . $repo . '/releases/tag/' . $tag;
    return $found[0];
}

function crma120_cache_key($repo) {
    return 'crma120_release_' . substr(hash('sha256', $repo), 0, 24);
}

function crma120_fetch($force = false) {
    $repo = crma120_configured_repo();
    if ($repo === '') return ['state' => 'disabled', 'at' => time()];
    $cache = crma120_cache_key($repo);
    if (!$force) {
        $saved = get_site_transient($cache);
        if (is_array($saved) && ($saved['repo'] ?? '') === $repo) return $saved;
    }
    $result = ['state' => 'error', 'at' => time(), 'repo' => $repo, 'reason' => 'GitHub could not be reached.'];
    $response = wp_safe_remote_get('https://api.github.com/repos/' . $repo . '/releases/latest', [
        'headers' => ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'CRM-Agent-WordPress-Updater/1.2.0'],
        'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 524288, 'sslverify' => true,
    ]);
    if (!is_wp_error($response)) {
        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status === 200) {
            $release = crma120_parse_release(json_decode(wp_remote_retrieve_body($response), true), $repo);
            if ($release) {
                $result = ['state' => 'ok', 'at' => time(), 'repo' => $repo, 'release' => $release];
            } else {
                $result['reason'] = 'Latest release has no valid standalone ZIP, SHA-256 digest or stable version tag.';
            }
        } elseif ($status === 404) {
            $result['reason'] = 'No published release found. Check repository visibility and release status.';
        } elseif (in_array($status, [403, 429], true)) {
            $result['reason'] = 'GitHub access or rate limit. Retry later.';
        } else {
            $result['reason'] = 'GitHub returned HTTP ' . $status . '.';
        }
    }
    set_site_transient($cache, $result, $result['state'] === 'ok' ? 6 * 3600 : 10 * 60);
    update_site_option('crma120_last_check', $result);
    return $result;
}

function crma120_update_data($result, $installed) {
    if (crma120_plugin_file() !== 'crm-agent/crm-agent.php' || ($result['state'] ?? '') !== 'ok' || !is_array($result['release'] ?? null)) return false;
    $r = $result['release'];
    if (version_compare($r['version'], $installed, '<=')) return false;
    return [
        'id' => CRMA120_URI, 'slug' => 'crm-agent', 'plugin' => crma120_plugin_file(),
        'version' => $r['version'], 'new_version' => $r['version'], 'url' => $r['url'],
        'package' => $r['package'], 'requires_php' => '7.4', 'requires' => '5.8',
        'crma120_sha256' => $r['sha256'],
    ];
}

// Native WordPress updater hook (introduced in WP 5.8).
add_filter('update_plugins_crm-agent.invalid', function ($previous, $headers, $file, $locales) {
    if ($file !== crma120_plugin_file()) return $previous;
    $result = crma120_fetch();
    $update = crma120_update_data($result, CRMA_VERSION);
    if ($update) return $update;
    if (($result['state'] ?? '') === 'ok' && $file === 'crm-agent/crm-agent.php') return ['id'=>CRMA120_URI,'slug'=>'crm-agent','version'=>CRMA_VERSION,'new_version'=>CRMA_VERSION,'url'=>$result['release']['url'],'package'=>''];
    return false;
}, 10, 4);

function crma120_publish($result) {
    $file = crma120_plugin_file();
    $transient = get_site_transient('update_plugins');
    if (!is_object($transient)) $transient = new stdClass();
    if (!isset($transient->response) || !is_array($transient->response)) $transient->response = [];
    if (!isset($transient->no_update) || !is_array($transient->no_update)) $transient->no_update = [];
    unset($transient->response[$file], $transient->no_update[$file]);
    $update = crma120_update_data($result, CRMA_VERSION);
    if ($update) $transient->response[$file] = (object) $update;
    elseif (($result['state'] ?? '') === 'ok') {
        $transient->no_update[$file] = (object) ['id' => CRMA120_URI, 'slug' => 'crm-agent', 'plugin' => $file, 'new_version' => CRMA_VERSION, 'package' => '', 'url' => $result['release']['url']];
    }
    set_site_transient('update_plugins', $transient);
}

function crma120_background() {
    if (is_multisite() && !is_main_site()) return;
    if (crma120_configured_repo() !== '') crma120_publish(crma120_fetch());
}
function crma120_schedule() {
    if (is_multisite() && !is_main_site()) return;
    if (crma120_configured_repo() !== '' && !wp_next_scheduled('crma120_release_check')) {
        wp_schedule_event(time() + 300, 'twicedaily', 'crma120_release_check');
    }
}
add_action('crma120_release_check', 'crma120_background');
add_action('admin_init', function () {
    if (current_user_can('update_plugins')) crma120_schedule();
});

function crma120_save_repo($input, $confirmed) {
    if (!current_user_can('update_plugins') || !is_string($input)) return false;
    $repo = crma120_repo($input);
    if (trim($input) !== '' && ($repo === '' || !$confirmed)) return false;
    $previous = crma120_configured_repo();
    update_site_option('crma120_github_repo', $repo);
    if ($previous !== '') delete_site_transient(crma120_cache_key($previous));
    if ($repo !== '') delete_site_transient(crma120_cache_key($repo));
    delete_site_option('crma120_last_check');
    // Remove only CRM's old pending update; leave other plugins' data intact.
    crma120_publish(['state' => 'disabled']);
    if ($repo === '') wp_clear_scheduled_hook('crma120_release_check');
    else crma120_schedule();
    return crma120_configured_repo() === $repo;
}

function crma120_validate_package($path, $release) {
    if (!is_string($path)) return false;
    clearstatcache(true, $path);
    if (!is_file($path) || filesize($path) !== $release['size'] || filesize($path) > CRMA120_MAX_ZIP) return false;
    $hash = hash_file('sha256', $path);
    if (!is_string($hash) || !hash_equals($release['sha256'], $hash)) return false;
    $raw = file_get_contents($path, false, null, 0, CRMA120_MAX_ZIP + 1);
    if (!is_string($raw)) return false;
    try {
        $entries = crma_zip_entries($raw, 300, 16000000, 4000000);
    } catch (Throwable $error) { return false; }
    if (!isset($entries['crm-agent/crm-agent.php'])) return false;
    foreach ($entries as $name => $contents) {
        if (strpos($name, 'crm-agent/') !== 0 || preg_match('~(?:^|/)(?:\.[^/]*|tests?|fixtures?|node_modules|vendor-bin)(?:/|$)~i', $name)) return false;
    }
    if(version_compare($release['version'],'1.2.3','>=')){
        foreach(['core.php','credentials118.php','agent121.php','agent122.php','frontend.php','workspace.php','integrations.php','updater120.php','assets/front.js','assets/front.css'] as $required)if(empty($entries['crm-agent/'.$required]))return false;
    }
    $header = $entries['crm-agent/crm-agent.php'];
    return preg_match('/^[ \t*#\/]*Plugin Name:[ \t]*CRM Agent[ \t]*\r?$/mi', $header)
        && preg_match('/^[ \t*#\/]*Version:[ \t]*([^\r\n]+)$/mi', $header, $version)
        && trim($version[1]) === $release['version']
        && (version_compare($release['version'],'1.2.3','<') || strpos($header,"const CRMA_VERSION = '".$release['version']."';")!==false)
        && preg_match('/^[ \t*#\/]*Requires PHP:[ \t]*([0-9]+(?:\.[0-9]+){1,2})[ \t]*\r?$/mi', $header, $php)
        && version_compare(PHP_VERSION, $php[1], '>=')
        && preg_match('/^[ \t*#\/]*Requires at least:[ \t]*([0-9]+(?:\.[0-9]+){1,2})[ \t]*\r?$/mi', $header, $wp)
        && version_compare(get_bloginfo('version'), $wp[1], '>=');
}

function crma120_download_error($message) {
    return new WP_Error('crma120_update_rejected', $message);
}

// The WordPress upgrader owns replacement, maintenance mode and core rollback.
// This hook supplies only an authenticated-by-hash, structurally checked ZIP.
add_filter('upgrader_pre_download', function ($reply, $package, $upgrader, $extra) {
    if (($extra['plugin'] ?? '') !== crma120_plugin_file()) return $reply;
    // Manual local ZIP uploads are the administrator's explicit recovery path.
    if (!is_string($package) || !preg_match('~^https?://~i', $package)) return $reply;
    $pending = get_site_transient('update_plugins');
    $offered = is_object($pending) ? ($pending->response[crma120_plugin_file()] ?? null) : null;
    $cached = crma120_fetch();
    $fresh = crma120_fetch(true);
    $release = $fresh['release'] ?? null;
    if (($fresh['state'] ?? '') !== 'ok' || !is_array($release)
        || $package !== $release['package'] || !version_compare($release['version'], CRMA_VERSION, '>')) {
        return crma120_download_error('CRM Agent update source changed or could not be verified. Check for updates again.');
    }
    $old = $cached['release'] ?? [];
    if ((($old['package'] ?? '') === $package && ($old['sha256'] ?? '') !== $release['sha256'])
        || (is_object($offered) && ($offered->package ?? '') === $package && ($offered->crma120_sha256 ?? '') !== $release['sha256'])) {
        crma120_publish(['state' => 'disabled']);
        return crma120_download_error('The published CRM Agent asset was modified. Review the GitHub release and check again.');
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $temp = wp_tempnam($release['name']);
    if (!$temp) return crma120_download_error('Cannot create a temporary update file.');
    $res = wp_safe_remote_get($package, [
        'timeout' => 90, 'redirection' => 3, 'stream' => true, 'filename' => $temp,
        'limit_response_size' => CRMA120_MAX_ZIP + 1, 'sslverify' => true,
    ]);
    if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200 || !crma120_validate_package($temp, $release)) {
        @unlink($temp);
        return crma120_download_error('CRM Agent update failed ZIP, version or SHA-256 verification. Installed plugin was not replaced.');
    }
    return $temp;
}, 10, 4);

// Native details dialog. Do not include untrusted GitHub HTML in WordPress.
add_filter('plugins_api', function ($value, $action, $args) {
    if ($action !== 'plugin_information' || !is_object($args) || ($args->slug ?? '') !== 'crm-agent' || crma120_configured_repo() === '') return $value;
    $result = crma120_fetch();
    if (($result['state'] ?? '') !== 'ok') return $value;
    $r = $result['release'];
    return (object) ['name' => 'CRM Agent', 'slug' => 'crm-agent', 'version' => $r['version'], 'homepage' => $r['url'],
        'requires' => '5.8', 'requires_php' => '7.4', 'download_link' => $r['package'],
        'sections' => ['description' => 'CRM Agent WordPress plugin. See the configured GitHub release for changes.',
            'changelog' => '<p><a href="' . esc_url($r['url']) . '" target="_blank" rel="noopener noreferrer">Review GitHub release notes</a></p>']];
}, 10, 3);

function crma120_ui() {
    if (!current_user_can('update_plugins')) return;
    $repo = crma120_configured_repo();
    echo '<section class="crma-card"><h2>GitHub plugin updates</h2><p>Installed version: <strong>' . esc_html(CRMA_VERSION) . '</strong>. WordPress checks the configured public repository in the background, normally twice daily. No GitHub token is required.</p>';
    if (crma120_plugin_file() !== 'crm-agent/crm-agent.php') echo '<p>Update checks require the original crm-agent plugin directory. Reinstall the official standalone package in staging.</p>';
    crma_form('github120_save');
    crma_field('github_repo', 'GitHub repository URL or owner/repository', $repo ? 'https://github.com/' . $repo : '');
    echo '<p><label><input type="checkbox" name="github_trust"> I control or trust this repository to publish executable plugin updates.</label></p><p>Clear the repository field and save to disconnect. Publish stable tagged Releases with a standalone ZIP and GitHub SHA-256 digest. Never upload the development source archive as an update.</p>';
    crma_end('Save GitHub repository');
    if ($repo !== '') {
        $last = get_site_option('crma120_last_check', []);
        if (is_array($last) && ($last['repo'] ?? '') === $repo && !empty($last['at'])) {
            echo '<p>Last checked: ' . esc_html(gmdate('Y-m-d H:i', (int) $last['at'])) . ' UTC.</p>';
            if (($last['state'] ?? '') === 'ok') {
                $version = $last['release']['version'];
                echo '<p>Latest release: <strong>' . esc_html($version) . '</strong> · ' . (version_compare($version, CRMA_VERSION, '>') ? 'Update available' : 'No newer release') . '</p>';
            } else echo '<p>' . esc_html($last['reason'] ?? 'Check unavailable.') . '</p>';
        }
        crma_form('github120_check');crma_end('Check for updates now');
        echo '<p><a class="button" href="' . esc_url(network_admin_url('plugins.php')) . '">Open Plugins to review or install updates</a></p><p>Updates require your approval by default. To install future versions automatically, explicitly enable WordPress auto-updates for CRM Agent on the Plugins screen. Protect the GitHub repository, tags and account.</p>';
    }
    echo '</section>';
}
