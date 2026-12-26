<?php
/**
 * Plugin Name: CRM Agent
 * Description: Native business-only CRM workspace and opt-in consultation widgets.
 * Version: 1.2.14
 * Author: Mohana Achuthan
 * Requires at least: 5.8
 * Update URI: https://crm-agent.invalid/standalone
 * Requires PHP: 7.4
 * Text Domain: crm-agent
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) exit;
const CRMA_VERSION = '1.2.14';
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
require_once __DIR__.'/agent1214.php';
require_once __DIR__.'/advanced1214.php';
require_once __DIR__.'/maintenance.php';
require_once __DIR__.'/payments.php';
require_once __DIR__.'/analytics.php';
require_once __DIR__.'/admin.php';
require_once __DIR__.'/workspace.php';
require_once __DIR__.'/frontend.php';
function crma14_install_site(){
    crma_install();
    crma119_schedule();
    crma120_schedule();
}
register_activation_hook(__FILE__, function ($network_wide=false) {
    if(!$network_wide||!is_multisite()){crma14_install_site();return;}
    $offset=0;
    do {
        $ids=get_sites(['fields'=>'ids','number'=>50,'offset'=>$offset]);
        foreach($ids as $id){
            switch_to_blog((int)$id);
            try{crma14_install_site();}finally{restore_current_blog();}
        }
        $offset+=count($ids);
    }while(count($ids)===50);
});
add_action('wp_initialize_site',function($site){
    if(!is_multisite()||!isset($site->blog_id))return;
    $network_id=(int)($site->site_id??get_current_network_id());
    $active=(array)get_network_option($network_id,'active_sitewide_plugins',[]);
    if(!isset($active[plugin_basename(__FILE__)]))return;
    switch_to_blog((int)$site->blog_id);
    try{crma14_install_site();}finally{restore_current_blog();}
},100);
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook('crma119_daily_cleanup'); wp_clear_scheduled_hook('crma120_release_check'); wp_clear_scheduled_hook('crma14_index_tick'); wp_clear_scheduled_hook('crma14_drive_tick'); });
add_action('admin_init','crma_maybe_install');
add_action('rest_api_init','crma_routes');

add_action('init',function(){ load_plugin_textdomain('crm-agent',false,dirname(plugin_basename(__FILE__)).'/languages'); });
