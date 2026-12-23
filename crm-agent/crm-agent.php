<?php
/**
 * Plugin Name: CRM Agent
 * Description: Native business-only CRM workspace and opt-in consultation widgets.
 * Version: 1.2.13
 * Author: Mohana Achuthan
 * Requires at least: 5.8
 * Update URI: https://crm-agent.invalid/standalone
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) exit;
const CRMA_VERSION = '1.2.13';
require_once __DIR__.'/core.php';
require_once __DIR__.'/security119.php';
require_once __DIR__.'/privacy119.php';
require_once __DIR__.'/updater120.php';
require_once __DIR__.'/knowledge116.php';
require_once __DIR__.'/appearance116.php';
require_once __DIR__.'/brand.php';
require_once __DIR__.'/sources.php';
require_once __DIR__.'/integrations.php';
require_once __DIR__.'/credentials118.php';
require_once __DIR__.'/agent121.php';
require_once __DIR__.'/agent122.php';
require_once __DIR__.'/maintenance.php';
require_once __DIR__.'/payments.php';
require_once __DIR__.'/analytics.php';
require_once __DIR__.'/admin.php';
require_once __DIR__.'/workspace.php';
require_once __DIR__.'/frontend.php';
register_activation_hook(__FILE__, function () { crma_install(); crma119_schedule(); crma120_schedule(); });
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook('crma119_daily_cleanup'); wp_clear_scheduled_hook('crma120_release_check'); });
add_action('admin_init','crma_maybe_install');
add_action('rest_api_init','crma_routes');
