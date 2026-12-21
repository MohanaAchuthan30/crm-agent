<?php
/**
 * Run with WP-CLI on a NEW disposable local WordPress install only:
 * CRMA119_DISPOSABLE=YES wp eval-file tests/wp-staging119.php
 * This intentionally leaves synthetic records for inspection; destroy the
 * disposable installation afterward. Never run on a live customer site.
 */
if (PHP_SAPI !== 'cli' || !defined('WP_CLI') || !WP_CLI || getenv('CRMA119_DISPOSABLE') !== 'YES') exit(1);
global $wpdb;
if (!function_exists('crma119_otp_allowed') || !crma_ready()) WP_CLI::error('Activate 1.1.9 first.');
foreach (['customers','sessions','messages','quotes','payments','projects','otp','limits'] as $table) {
    if ((int) $wpdb->get_var('SELECT COUNT(*) FROM '.crma_table($table)) !== 0) WP_CLI::error('Use an empty, disposable CRM installation.');
}
if (get_option('crma119_captcha_secret') || get_option('crma_smtp_secret') || get_option('crma_rzp_id')) WP_CLI::error('Do not use real credentials.');
$n=0;
function crma119_test_assert($condition,$label) {
    global $n;
    if (!$condition) throw new RuntimeException($label);
    $n++; WP_CLI::log('PASS '.$label);
}
function crma119_test_rest($route,$body=[],$token='') {
    $r=new WP_REST_Request('POST','/crm-agent/v1/'.$route);
    $r->set_header('Content-Type','application/json');
    if ($token!=='') $r->set_header('X-CRMA-Session',$token);
    $r->set_body(wp_json_encode($body));
    $response=rest_do_request($r);
    return [$response->get_status(),$response->get_data()];
}
$old = get_option('crma_enabled','0');
$old_checkout = get_option('crma_test_checkout','0');
$old_proxy = get_option('crma119_trusted_proxies',[]);
$old_captcha = get_option('crma119_captcha',[]);
$old_https = $_SERVER['HTTPS']??null;
$old_ip = $_SERVER['REMOTE_ADDR']??null;
$codes=[];
$mail = function ($return,$attrs) use (&$codes) {
    if (preg_match('/verification code: ([0-9]{8})/',$attrs['message'],$m)) foreach((array)$attrs['to'] as $recipient) $codes[(string)$recipient]=$m[1];
    return true;
};
add_filter('pre_wp_mail',$mail,10,2);
try {
    $_SERVER['HTTPS']='on';
    $_SERVER['REMOTE_ADDR']='203.0.113.20';
    update_option('crma119_trusted_proxies',[],false);
    update_option('crma119_captcha',['enabled'=>false],false);
    update_option('crma_enabled','1',false);
    update_option('crma_test_checkout','0',false);
    $tokens=[];
    for($i=0;$i<35;$i++){
        [$status,$data]=crma119_test_rest('start',['consent'=>true]);
        crma119_test_assert($status===200&&!empty($data['token']),'shared IP session '.$i);
        $tokens[]=$data['token'];
    }
    $email='synthetic-one@example.test';
    [$status]=crma119_test_rest('otp',['email'=>$email],$tokens[0]);
    crma119_test_assert($status===200,'victim OTP requested');
    $code=$codes[$email]??'';
    crma119_test_assert(strlen($code)===8,'OTP intercepted; no external email');
    $wrong=$code==='11111111'?'22222222':'11111111';
    for($i=0;$i<5;$i++){
        [$status]=crma119_test_rest('verify',['email'=>$email,'code'=>$wrong],$tokens[1]);
        crma119_test_assert($status===400,'unrelated session rejected '.$i);
    }
    [$status]=crma119_test_rest('verify',['email'=>$email,'code'=>$wrong],$tokens[1]);
    crma119_test_assert($status===429,'attacker session blocked');
    [$status,$data]=crma119_test_rest('verify',['email'=>$email,'code'=>$code],$tokens[0]);
    crma119_test_assert($status===200&&!empty($data['verified']),'victim correctly verifies despite attacker');
    $verified=$data['token'];
    [$status]=crma119_test_rest('verify',['email'=>$email,'code'=>$code],$tokens[0]);
    crma119_test_assert(in_array($status,[400,401,409,429],true),'replay rejected with client error');
    [$status]=crma119_test_rest('chat',['message'=>'Synthetic privacy test'],$verified);
    crma119_test_assert($status===200,'verified conversation stored');
    $export=crma119_privacy_export($email,1);
    crma119_test_assert(!empty($export['data']),'WordPress privacy export contains records');
    crma119_test_assert(crma119_privacy_erase($email)['items_retained'],'erasure blocked while widgets enabled');
    update_option('crma_enabled','0',false);
    $result=crma119_privacy_erase($email,1);
    crma119_test_assert($result['items_removed']&&!$result['items_retained'],'confirmed subject erased with widgets disabled');
    crma119_test_assert(crma119_privacy_export($email,1)['data']===[],'erased subject no longer exportable');
    $table=crma_table('sessions');
    $wpdb->insert($table,['token'=>crma_hash('expired-synthetic'),'customer'=>0,'expires'=>time()-5]);
    $wpdb->insert($table,['token'=>crma_hash('active-synthetic'),'customer'=>0,'expires'=>time()+900]);
    crma119_test_assert(crma119_cleanup(),'cleanup succeeds');
    crma119_test_assert(!(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE token=%s",crma_hash('expired-synthetic'))),'expired session deleted');
    crma119_test_assert((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE token=%s",crma_hash('active-synthetic')))===1,'active session retained');
    WP_CLI::success($n.' staging checks passed.');
} finally {
    remove_filter('pre_wp_mail',$mail,10);
    update_option('crma_enabled',$old,false);
    update_option('crma_test_checkout',$old_checkout,false);
    update_option('crma119_trusted_proxies',$old_proxy,false);
    update_option('crma119_captcha',$old_captcha,false);
    if($old_https===null)unset($_SERVER['HTTPS']);else $_SERVER['HTTPS']=$old_https;
    if($old_ip===null)unset($_SERVER['REMOTE_ADDR']);else $_SERVER['REMOTE_ADDR']=$old_ip;
}
