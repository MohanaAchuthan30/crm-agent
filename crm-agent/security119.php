<?php
if (!defined('ABSPATH')) exit;

/** Normalize only numeric addresses. Never resolve DNS or trust client headers by default. */
function crma119_address($value) {
    if (!is_string($value) || strlen($value) > 64) return '';
    $ip = trim($value);
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return '';
    $packed = inet_pton($ip);
    return $packed === false ? '' : inet_ntop($packed);
}

function crma119_cidr($value) {
    if (!is_string($value)) return null;
    $parts = explode('/', trim($value));
    if (count($parts) > 2 || ($address = crma119_address($parts[0])) === '') return null;
    $bytes = inet_pton($address);
    $max = strlen($bytes) * 8;
    if (isset($parts[1]) && !preg_match('/^[0-9]{1,3}$/D', $parts[1])) return null;
    $bits = isset($parts[1]) ? (int) $parts[1] : $max;
    // Reject trust-all ranges; configure the exact IPs or ranges of your own proxies.
    if ($bits < 1 || $bits > $max) return null;
    return [$bytes, $bits, $address . '/' . $bits];
}

function crma119_proxy_list($raw) {
    if (!is_string($raw) || strlen($raw) > 4096) return null;
    $items = preg_split('/[\s,]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY);
    if (count($items) > 32) return null;
    $out = [];
    foreach ($items as $item) {
        $range = crma119_cidr($item);
        if (!$range) return null;
        $out[] = $range[2];
    }
    return array_values(array_unique($out));
}

function crma119_trusted($ip, $ranges) {
    $address = crma119_address($ip);
    if ($address === '') return false;
    $packed = inet_pton($address);
    foreach ((array) $ranges as $range) {
        $parsed = crma119_cidr($range);
        if (!$parsed || strlen($packed) !== strlen($parsed[0])) continue;
        [$network, $bits] = $parsed;
        $whole = intdiv($bits, 8);
        $rest = $bits % 8;
        if (substr($packed, 0, $whole) !== substr($network, 0, $whole)) continue;
        if (!$rest || ((ord($packed[$whole]) ^ ord($network[$whole])) & (255 << (8 - $rest))) === 0) return true;
    }
    return false;
}

function crma119_client_ip($server, $ranges) {
    $peer = crma119_address($server['REMOTE_ADDR'] ?? '');
    if ($peer === '') return 'unknown';
    if (!crma119_trusted($peer, $ranges)) return $peer;
    $forwarded = $server['HTTP_X_FORWARDED_FOR'] ?? '';
    if (!is_string($forwarded) || strlen($forwarded) > 2048 || $forwarded === '') return $peer;
    $chain = explode(',', $forwarded);
    if (count($chain) > 16) return $peer;
    foreach ($chain as &$hop) {
        $hop = crma119_address($hop);
        if ($hop === '') return $peer;
    }
    unset($hop);
    // Walk right to left: untrusted entries to the left cannot spoof the client.
    foreach (array_reverse($chain) as $hop) {
        if (!crma119_trusted($hop, $ranges)) return $hop;
    }
    return $peer;
}

function crma119_ip($kind, $limit) {
    return crma_limit('v119:' . $kind . ':ip:' . crma_ip(), $limit, 3600);
}

/** Limits reserve individual capacity before touching the shared provider budget. */
function crma14_abuse_ip() {
    $ip=crma_ip();$bin=@inet_pton($ip);
    if(is_string($bin)&&strlen($bin)===16){
        if(substr($bin,0,12)===str_repeat("\0",10)."\xff\xff")return inet_ntop(substr($bin,12));
        return inet_ntop(substr($bin,0,8).str_repeat("\0",8)).'/64';
    }
    return $ip;
}
function crma14_security_limits() {
    $v=(array)get_option('crma14_security_limits',[]);
    $site=max(40,min(10000,(int)($v['ai_hour']??100)));
    return ['ai_hour'=>$site,'ai_ip'=>max(2,min((int)($v['ai_ip']??12),intdiv($site,4))),
        'mail_day'=>max(25,min(5000,(int)($v['mail_day']??200))),
        'retention_days'=>max(7,min(730,(int)($v['retention_days']??90))),
        'retention_enabled'=>!empty($v['retention_enabled']),
        'contacts'=>!empty($v['contacts']),'erase_uninstall'=>!empty($v['erase_uninstall'])];
}
function crma14_ai_allowed($session){
    $v=crma14_security_limits();
    if(!crma_limit('qa-ai-ip:'.crma14_abuse_ip(),$v['ai_ip'],3600)
       ||!crma_limit('qa-ai-session:'.(int)$session->id,$v['ai_ip'],3600))return false;
    // Anonymous traffic cannot spend the last 20% reserved for authenticated customers.
    if(!empty($session->customer)){
        if(!crma_limit('qa-ai-customer:'.(int)$session->customer,$v['ai_ip'],3600))return false;
    }elseif(!crma_limit('qa-ai-anonymous',(int)floor($v['ai_hour']*0.8),3600)){
        $hour=intdiv(time(),3600);if((int)get_option('crma14_budget_alert',-1)!==$hour)update_option('crma14_budget_alert',$hour,false);return false;
    }
    if(crma_limit('qa-ai-site',$v['ai_hour'],3600))return true;
    $hour=intdiv(time(),3600);
    if((int)get_option('crma14_budget_alert',-1)!==$hour)update_option('crma14_budget_alert',$hour,false);
    return false;
}
function crma14_start_required(){
    // Bounded anonymous starts before a challenge; challenged visitors still face AI limits.
    $local=crma_limit('qa-start-ai-ip:'.crma14_abuse_ip(),8,3600);
    if(!$local)return true;
    $site=crma_limit('qa-start-ai-site',max(30,(int)(crma14_security_limits()['ai_hour']*0.75)),3600);
    return !$site;
}
function crma14_mail_allowed($hash){
    $v=crma14_security_limits();
    return crma_limit('qa-mail-ip:'.crma14_abuse_ip(),12,3600)
       &&crma_limit('qa-mail-recipient-hour:'.$hash,3,3600)
       &&crma_limit('qa-mail-recipient-day:'.$hash,10,86400)
       &&crma_limit('qa-mail-site-day',$v['mail_day'],86400);
}
function crma14_captcha_ready(){
    return crma119_captcha_sitekey()!==''&&crma_decrypt((string)get_option('crma119_captcha_secret',''))!=='';
}
function crma119_otp_bucket($kind, $session, $email_hash) {
    return 'v119:' . $kind . ':session:' . (int) $session->id . ':email:' . $email_hash;
}

function crma119_otp_allowed($kind, $session, $email_hash) {
    // Session-email isolation prevents a different session consuming the victim's attempts.
    // Additional session and IP caps bound email cycling and disposable-session abuse.
    $request = $kind === 'request';
    return crma_limit(crma119_otp_bucket($kind, $session, $email_hash), $request ? 3 : 5, 3600)
        && crma_limit('v119:' . $kind . ':session:' . (int) $session->id, $request ? 5 : 20, 3600)
        && crma119_ip($kind, $request ? 120 : 400)
        && (!$request || crma_limit('v119:request:ip-email:' . crma_ip() . ':' . $email_hash, 8, 3600));
}

function crma119_captcha_config() {
    $config = get_option('crma119_captcha', []);
    return is_array($config) ? $config : [];
}

function crma119_captcha_sitekey() {
    $config = crma119_captcha_config();
    return !empty($config['enabled']) ? (string) ($config['sitekey'] ?? '') : '';
}

function crma119_claim_captcha($token) {
    global $wpdb;
    $table = crma_table('limits');
    // Unique bucket, independent of the wall-clock rate-limit window.
    return $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $table (bucket,hits,expires) VALUES (%s,1,%d)", crma_hash('v119:captcha:' . $token), time() + 600)) === 1;
}

function crma119_captcha_ok($token, $action='crma_otp') {
    $config = crma119_captcha_config();
    if (empty($config['enabled']) || empty($config['sitekey']) || !in_array($action,['crma_otp','crma_start'],true)) return false;
    $secret = crma_decrypt((string) get_option('crma119_captcha_secret', ''));
    if (!$secret || !is_string($token) || strlen($token) > 2048 || !preg_match('/^[!-~]+$/D', $token)) return false;
    // Block duplicate local use even if provider redemption state has not propagated.
    if (!crma119_claim_captcha($token)) return false;
    $result = wp_safe_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
        'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 16384,
        'body' => ['secret' => $secret, 'response' => $token],
    ]);
    if (is_wp_error($result) || (int) wp_remote_retrieve_response_code($result) !== 200) return false;
    $data = json_decode(wp_remote_retrieve_body($result), true);
    $hostname = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    return is_array($data) && ($data['success'] ?? false) === true
        && ($data['action'] ?? '') === $action && $hostname !== ''
        && strtolower((string) ($data['hostname'] ?? '')) === $hostname;
}

function crma119_save_security() {
    $ranges = crma119_proxy_list(crma_post('trusted_proxies', 4096));
    if ($ranges === null) return false;
    $sitekey = crma_post('captcha_sitekey', 200);
    $secret = crma_post('captcha_secret', 500);
    $enabled = isset($_POST['captcha_enabled']);
    $old = crma119_captcha_config();
    $cipher = (string) get_option('crma119_captcha_secret', '');
    if (isset($_POST['captcha_remove'])) {
        $enabled = false; $sitekey = ''; $cipher = '';
    } else {
        if ($sitekey !== '' && !preg_match('/^[A-Za-z0-9_-]{5,200}$/D', $sitekey)) return false;
        if ($secret !== '' && !preg_match('/^[A-Za-z0-9_-]{5,500}$/D', $secret)) return false;
        if ($sitekey !== ($old['sitekey'] ?? '') && $secret === '' && $sitekey !== '') return false;
        if ($secret !== '') $cipher = crma_encrypt($secret);
        if ($enabled && ($sitekey === '' || $cipher === '' || crma_decrypt($cipher) === '')) return false;
    }
    update_option('crma119_trusted_proxies', $ranges, false);
    if ($cipher === '') delete_option('crma119_captcha_secret');
    else update_option('crma119_captcha_secret', $cipher, false);
    update_option('crma119_captcha', ['sitekey' => $sitekey, 'enabled' => $enabled], false);
    $v=crma14_security_limits();
    foreach(['ai_hour','ai_ip','mail_day','retention_days'] as $k)if(isset($_POST[$k]))$v[$k]=max(1,(int)crma_post($k,8));
    $v['retention_enabled']=isset($_POST['retention_enabled'])&&isset($_POST['retention_ack']);
    $v['contacts']=isset($_POST['allow_business_contacts']);$v['erase_uninstall']=isset($_POST['erase_uninstall']);
    update_option('crma14_security_limits',$v,false);
    return true;
}

function crma119_security_ui() {
    echo '<h3>Visitor rate limiting &amp; bot protection</h3><p>Direct connections use the connecting IP. Only list reverse proxies whose forwarded headers are controlled by your hosting provider. Never add arbitrary client networks. If the server already restores visitor IPs, leave this blank. The plugin reads X-Forwarded-For from configured proxy addresses only.</p>';
    $ranges = get_option('crma119_trusted_proxies', []);
    $config = crma119_captcha_config();
    crma_form('security119');
    crma_area('trusted_proxies', 'Trusted proxy IPv4/IPv6 addresses or CIDRs (one per line)', implode("\n", (array) $ranges));
    echo '<p>Use <a href="https://www.cloudflare.com/products/turnstile/" target="_blank" rel="noopener noreferrer">Cloudflare Turnstile</a> to enable sending email codes. Without valid Turnstile settings, OTP sending is disabled. Configure a widget for this site hostname. Visitors contact Cloudflare for email verification or after unusual chat-start traffic. Update your privacy notice.</p>';
    crma_field('captcha_sitekey', 'Turnstile site key (public)', $config['sitekey'] ?? '');
    crma_field('captcha_secret', 'Turnstile secret (blank keeps saved key)', '', 'password');
    echo '<p>Secret: ' . (get_option('crma119_captcha_secret') ? 'Saved' : 'Not configured') . '</p>';
    echo '<p><label><input type="checkbox" name="captcha_enabled" ' . checked(!empty($config['enabled']), true, false) . '> Require CAPTCHA before sending verification codes</label></p>';
    echo '<p><label><input type="checkbox" name="captcha_remove"> Remove saved CAPTCHA settings</label></p>';
    $v=crma14_security_limits();
    crma_field('ai_hour','Site AI calls per hour (40–10000)',$v['ai_hour'],'number');
    crma_field('ai_ip','AI calls per visitor network/hour (max one quarter of site budget)',$v['ai_ip'],'number');
    crma_field('mail_day','Site verification emails per UTC day',$v['mail_day'],'number');
    crma_field('retention_days','Conversation retention days (7–730)',$v['retention_days'],'number');
    echo '<p><label><input type="checkbox" name="retention_enabled" '.checked($v['retention_enabled'],true,false).'> Enable automatic deletion of older conversations, events and consent records</label></p>';
    echo '<p><label><input type="checkbox" name="retention_ack" '.checked($v['retention_enabled'],true,false).'> I have backed up CRM data and understand deletion cannot be undone</label></p>';
    echo '<p><label><input type="checkbox" name="allow_business_contacts" '.checked($v['contacts'],true,false).'> Allow reviewed business contacts and links in approved AI sources</label></p>';
    echo '<p><label><input type="checkbox" name="erase_uninstall" '.checked($v['erase_uninstall'],true,false).'> Permanently erase CRM data and saved credentials only when deleting the plugin (not deactivating)</label></p>';
    crma_end('Save visitor security settings');
    if((int)get_option('crma14_budget_alert',-1)===intdiv(time(),3600))echo '<p class="notice notice-warning">Anonymous or total AI budget reached this hour. Review traffic and limits.</p>';
    if (get_option('crma119_captcha_secret')) crma118_reveal_form('captcha');
    $last = get_option('crma119_cleanup_last', []);
    echo '<h3>Automatic cleanup</h3><p>Daily WP-Cron removes expired sessions, verification codes and rate-limit counters in bounded batches. Conversation history and analytics events are kept unless you explicitly enable deletion and acknowledge the backup warning; commercial records remain for owner review. Set up a hosting cron if WP-Cron is disabled.</p>';
    if (!empty($last['at'])) echo '<p>Last cleanup: ' . esc_html(gmdate('Y-m-d H:i:s', (int) $last['at'])) . ' UTC · ' . (!empty($last['ok']) ? 'Completed' : 'Incomplete; will retry') . '</p>';
    echo '<h3>Personal data tools</h3><p>Use WordPress Tools → Export Personal Data or Erase Personal Data with the confirmed customer email address. Pause CRM widgets and finish in-flight work before erasure. Quotation, payment and project records are retained for owner review; the eraser reports retained records.</p>';
}

function crma119_schedule() {
    if (!wp_next_scheduled('crma119_daily_cleanup')) wp_schedule_event(time() + 300, 'daily', 'crma119_daily_cleanup');
}

function crma119_cleanup() {
    if (!crma_ready()) return false;
    global $wpdb;
    $now = time(); $deleted = 0; $ok = true;
    foreach (['otp', 'limits', 'sessions'] as $name) {
        $table = crma_table($name);
        for ($batch = 0; $batch < 20; $batch++) {
            $count = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE expires<=%d LIMIT 1000", $now));
            if ($count === false) { $ok = false; break; }
            $deleted += (int) $count;
            if ($count < 1000) break;
        }
        if ($batch === 20) $ok = false;
    }
    $retention=crma14_security_limits();
    $cutoff=$now-$retention['retention_days']*86400;
    if($retention['retention_enabled'])foreach(['messages','events','consents'] as $name){
        $table=crma_table($name);
        for($batch=0;$batch<20;$batch++){
            $count=$wpdb->query($wpdb->prepare("DELETE FROM $table WHERE created<%d LIMIT 1000",$cutoff));
            if($count===false){$ok=false;break;}$deleted+=(int)$count;if($count<1000)break;
        }
        if($batch===20)$ok=false;
    }
    update_option('crma119_cleanup_last', ['at' => time(), 'ok' => $ok, 'deleted' => $deleted], false);
    return $ok;
}

add_action('admin_init', function () {
    if (current_user_can('manage_options') && crma_ready()) crma119_schedule();
});
add_action('crma119_daily_cleanup', 'crma119_cleanup');

add_action('admin_notices',function(){
    if(current_user_can('manage_options')&&(int)get_option('crma14_budget_alert',-1)===intdiv(time(),3600))
        echo '<div class="notice notice-warning"><p>CRM Agent: the anonymous or total AI request budget has been reached this hour. Review visitor traffic and Security settings.</p></div>';
});

// Add query/retention indexes on existing same-version installations without changing record schema.
add_action('admin_init',function(){
    if(!current_user_can('manage_options')||!crma_ready()||get_option('crma14_qa_indexes')==='1')return;
    global $wpdb;
    foreach(['messages'=>['created'=>'created'],'events'=>['session_created'=>'session_id,created','name_created'=>'name,created','customer_created'=>'customer,created'],'consents'=>['created'=>'created']] as $name=>$indexes){
        $table=crma_table($name);
        foreach($indexes as $index=>$columns){
            $exists=$wpdb->get_var($wpdb->prepare("SHOW INDEX FROM $table WHERE Key_name=%s",$index));
            if(!$exists&&$wpdb->query("ALTER TABLE $table ADD INDEX $index ($columns)")===false)return;
        }
    }
    update_option('crma14_qa_indexes','1',false);
});
