<?php
if (!defined('ABSPATH')) exit;
const CRMA_SCHEMA=1;
const CRMA_CATALOGUE_AI_LIMIT=1000;
function crma_table($name){global $wpdb; if(!in_array($name,['sessions','customers','messages','otp','limits','knowledge','services','quotes','projects','events','gaps','documents','payments','reports','consents','audit','requirements'],true))throw new InvalidArgumentException('Table');return $wpdb->prefix.'crma_'.$name;}
function crma_install(){if((int)get_option('crma_schema',0)>CRMA_SCHEMA)wp_die('A newer CRM Agent schema is installed. Downgrade refused.');if(!function_exists('openssl_encrypt'))wp_die('CRM Agent requires PHP OpenSSL.');if((int)get_option('crma_schema',0)===CRMA_SCHEMA){if(!crma_ready())wp_die('CRM Agent key or schema mismatch. Restore the original configuration.');return;}global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php';$c=$wpdb->get_charset_collate();$defs=[
'sessions'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, token char(64) NOT NULL, customer bigint unsigned NOT NULL DEFAULT 0, expires bigint NOT NULL, PRIMARY KEY  (id), UNIQUE KEY token (token)',
'customers'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, email_hash char(64) NOT NULL, details longtext NOT NULL, created bigint NOT NULL, PRIMARY KEY  (id), UNIQUE KEY email_hash (email_hash)',
'messages'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, session_id bigint unsigned NOT NULL, customer bigint unsigned NOT NULL DEFAULT 0, role varchar(12) NOT NULL, body longtext NOT NULL, created bigint NOT NULL, PRIMARY KEY  (id), KEY session_id (session_id), KEY customer (customer), KEY created (created)',
'otp'=>'email_hash char(64) NOT NULL, session_id bigint unsigned NOT NULL, code_hash char(64) NOT NULL, expires bigint NOT NULL, PRIMARY KEY  (email_hash,session_id)',
'limits'=>'bucket char(64) NOT NULL, hits int unsigned NOT NULL DEFAULT 0, expires bigint NOT NULL, PRIMARY KEY  (bucket)',
'knowledge'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, question text NOT NULL, answer longtext NOT NULL, PRIMARY KEY  (id)',
'services'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, title varchar(200) NOT NULL, description text NOT NULL, price bigint unsigned NOT NULL, PRIMARY KEY  (id)',
'quotes'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, customer bigint unsigned NOT NULL, scope text NOT NULL, amount bigint unsigned NOT NULL, status varchar(30) NOT NULL, created bigint NOT NULL, expires bigint NOT NULL DEFAULT 0, request_key char(64) DEFAULT NULL, PRIMARY KEY  (id), KEY customer (customer), UNIQUE KEY request_key (request_key)',
'projects'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, customer bigint unsigned NOT NULL, quote_id bigint unsigned NOT NULL, title varchar(200) NOT NULL, status varchar(200) NOT NULL, PRIMARY KEY  (id), KEY customer (customer), UNIQUE KEY quote_id (quote_id)',
'events'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, session_id bigint unsigned NOT NULL, customer bigint unsigned NOT NULL, name varchar(50) NOT NULL, created bigint NOT NULL, PRIMARY KEY  (id), KEY created (created), KEY session_created (session_id,created), KEY name_created (name,created), KEY customer_created (customer,created)',
'gaps'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, topic_hash char(64) NOT NULL, customer bigint unsigned NOT NULL, topic varchar(190) NOT NULL, PRIMARY KEY  (id), UNIQUE KEY dedup (topic_hash,customer)',
'documents'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, title varchar(200) NOT NULL, body longtext NOT NULL, created bigint NOT NULL, PRIMARY KEY  (id)',
'payments'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, quote_id bigint unsigned NOT NULL, customer bigint unsigned NOT NULL, receipt varchar(40) NOT NULL, merchant varchar(100) NOT NULL, amount bigint unsigned NOT NULL, order_id varchar(80) DEFAULT NULL, payment_id varchar(80) DEFAULT NULL, status varchar(30) NOT NULL, created bigint NOT NULL, updated bigint NOT NULL, PRIMARY KEY  (id), UNIQUE KEY quote_id (quote_id), UNIQUE KEY receipt (receipt), UNIQUE KEY order_id (order_id), UNIQUE KEY payment_id (payment_id)',
'reports'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, owner bigint unsigned NOT NULL, title varchar(100) NOT NULL, config text NOT NULL, PRIMARY KEY  (id), KEY owner (owner)',
'consents'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, session_id bigint unsigned NOT NULL, policy varchar(30) NOT NULL, created bigint NOT NULL, PRIMARY KEY  (id), KEY session_id (session_id), KEY created (created)',
'audit'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, actor bigint unsigned NOT NULL, action varchar(50) NOT NULL, outcome varchar(20) NOT NULL, created bigint NOT NULL, PRIMARY KEY  (id), KEY created (created)',
'requirements'=>'id bigint unsigned NOT NULL AUTO_INCREMENT, customer bigint unsigned NOT NULL, details longtext NOT NULL, created bigint NOT NULL, request_key char(64) DEFAULT NULL, PRIMARY KEY  (id), KEY customer (customer), UNIQUE KEY request_key (request_key)'];
foreach($defs as $n=>$sql){$t=crma_table($n);dbDelta("CREATE TABLE $t (\n".preg_replace('/, (?![^()]*\))/',",\n",$sql)."\n) ENGINE=InnoDB $c;");if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($t)))!==$t) wp_die('CRM Agent schema installation failed.');$engine=$wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s',$t));if(strtolower((string)$engine)!=='innodb')wp_die('CRM Agent requires InnoDB for its own tables.');$expected=[];foreach(preg_split('/, (?![^()]*\))/', $sql) as $def){if(preg_match('/^([a-z_][a-z_0-9]*) (?:bigint|int|char|varchar|text|longtext)\b/',$def,$match))$expected[]=$match[1];}$columns=$wpdb->get_col("SHOW COLUMNS FROM $t");if(array_diff($expected,(array)$columns))wp_die('CRM Agent database columns are incomplete.');}if(!get_option('crma_master_key')){if((int)get_option('crma_schema',0)!==0)wp_die('CRM encryption key missing. Restore backup before continuing.');add_option('crma_master_key',bin2hex(random_bytes(32)),'',false);}if(!preg_match('/^[a-f0-9]{64}$/D',(string)get_option('crma_master_key')))wp_die('CRM encryption key invalid.');$fp=hash('sha256',get_option('crma_master_key'));$stored=get_option('crma_key_fingerprint','');if($stored!==''&&!hash_equals($stored,$fp))wp_die('CRM encryption key mismatch. Restore original key.');add_option('crma_key_fingerprint',$fp,'',false);update_option('crma_schema',CRMA_SCHEMA,false);add_option('crma_config',['name'=>'CRM Agent','provider'=>'rules','model'=>'gpt-4o-mini','color'=>'#17211e'], '',false);add_option('crma_enabled','0','',false);}
function crma_maybe_install(){if(current_user_can('manage_options')&&(int)get_option('crma_schema',0)<CRMA_SCHEMA)crma_install();}
function crma_ready(){return function_exists('openssl_encrypt') && (int)get_option('crma_schema',0)===CRMA_SCHEMA && preg_match('/^[a-f0-9]{64}$/D',(string)get_option('crma_master_key',''))===1 && hash_equals((string)get_option('crma_key_fingerprint',''),hash('sha256',(string)get_option('crma_master_key','')));}
function crma_cfg(){return array_merge(['name'=>'CRM Agent','provider'=>'rules','model'=>'gpt-4o-mini','color'=>'#17211e'],(array)get_option('crma_config',[]));}
function crma_key(){ $key=get_option('crma_master_key','');if(!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key))throw new RuntimeException('Missing CRM key');return hex2bin($key);}
function crma_hash($v){return hash_hmac('sha256',$v,crma_key());}
function crma_encrypt($v){$iv=random_bytes(12);$tag='';$ct=openssl_encrypt($v,'aes-256-gcm',crma_key(),OPENSSL_RAW_DATA,$iv,$tag);if($ct===false)throw new RuntimeException('Encryption failed');return base64_encode($iv.$tag.$ct);}
function crma_decrypt($v){$b=base64_decode($v,true);if($b===false||strlen($b)<28)return ''; $r=openssl_decrypt(substr($b,28),'aes-256-gcm',crma_key(),OPENSSL_RAW_DATA,substr($b,0,12),substr($b,12,16));return $r===false?'':$r;}
function crma_error($message='Request unavailable. Please retry.', $status=400){return new WP_Error('crma_error',$message,['status'=>$status]);}
function crma_limit($key,$max,$window){global $wpdb;$t=crma_table('limits');$bucket=crma_hash($key.'|'.floor(time()/$window));$expires=(floor(time()/$window)+1)*$window;$r=$wpdb->query($wpdb->prepare("INSERT INTO $t (bucket,hits,expires) VALUES (%s,1,%d) ON DUPLICATE KEY UPDATE hits=hits+1",$bucket,$expires));if($r===false)return false;return (int)$wpdb->get_var($wpdb->prepare("SELECT hits FROM $t WHERE bucket=%s",$bucket))<=$max;}
function crma_ip() {
    return crma119_client_ip($_SERVER, get_option('crma119_trusted_proxies', []));
}
function crma_session($r){global $wpdb;$token=$r->get_header('x-crma-session');if(!preg_match('/^[a-f0-9]{64}$/D',(string)$token))return null;$t=crma_table('sessions');return $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE token=%s AND expires>%d",crma_hash($token),time()));}
function crma_event($s,$name){global $wpdb;$wpdb->insert(crma_table('events'),['session_id'=>(int)$s->id,'customer'=>(int)$s->customer,'name'=>$name,'created'=>time()]);}
function crma_start($r){global $wpdb;if(!crma119_ip('start',120))return crma_error('Please try later.',429);$notice=$r->get_param('notice_action')==='continue-v1';if(!$notice&&$r->get_param('consent')!==true)return crma_error('Privacy acknowledgement required.');$cfg=crma_cfg();$provider=crma_active_provider($cfg);$policy='storage-v1'; $state=crma122_chat_state($cfg);if($r->get_param('external_ai')===true){if(!$state['external_ai']||($r->get_param('external_provider')!==$provider||$r->get_param('external_policy')!==$state['policy']))return crma_error('Chat settings changed. Review the current privacy options and try again.',409);if(crma14_captcha_ready()&&crma14_start_required()&&!crma119_captcha_ok($r->get_param('captcha_token'),'crma_start')){
        return new WP_Error('crma_start_challenge','Complete the security check and retry.',['status'=>429]);
    }$policy=crma122_policy($provider);}$token=bin2hex(random_bytes(32));if(!$wpdb->insert(crma_table('sessions'),['token'=>crma_hash($token),'customer'=>0,'expires'=>time()+86400]))return crma_error();$s=(object)['id'=>$wpdb->insert_id,'customer'=>0];if(!$wpdb->insert(crma_table('consents'),['session_id'=>$s->id,'policy'=>$policy,'created'=>time()])){$wpdb->delete(crma_table('sessions'),['id'=>$s->id]);return crma_error();}crma_event($s,$notice?'notice_continued':'privacy_checkbox');crma_event($s,'chat_started');return ['token'=>$token,'external_ai'=>$policy!=='storage-v1','provider'=>$provider];}
function crma_safe_contact($v,$n){return is_string($v)?sanitize_text_field(substr($v,0,$n)):'';}
function crma_email($r){$raw=$r->get_param('email');if(!is_string($raw))return ''; $e=strtolower(trim($raw));return strlen($e)<=254&&is_email($e)?$e:'';}
function crma_request_otp($r, $s) {
    global $wpdb;
    if ($s->customer) return crma_error('Sign out before changing identity.', 409);
    $email = crma_email($r);
    if (!$email) return crma_error('Enter a valid email.');
    $hash = crma_hash($email);
    if (!crma14_captcha_ready()) return crma_error('Email verification is not available until the website configures its security check.',503);
    if (!crma119_otp_allowed('request', $s, $hash)) return crma_error('Please try later.', 429);
    if (!crma119_captcha_ok($r->get_param('captcha_token'))) return crma_error('Complete the security check and retry.', 400);
    if (!crma14_mail_allowed($hash)) return crma_error('Please try later.',429);
    $code = (string) random_int(10000000, 99999999);
    $sessions = crma_table('sessions');
    if ($wpdb->query('START TRANSACTION') === false) return crma_error('Verification unavailable.', 503);
    try {
        $locked = $wpdb->get_row($wpdb->prepare("SELECT id FROM $sessions WHERE id=%d AND token=%s AND customer=0 AND expires>%d FOR UPDATE", $s->id, $s->token, time()));
        if (!$locked) {
            if ($wpdb->last_error) throw new RuntimeException('Session lookup');
            $wpdb->query('ROLLBACK');
            return crma_error('Verification session changed. Start again if needed.', 409);
        }
        $saved = $wpdb->replace(crma_table('otp'), [
            'email_hash' => $hash, 'session_id' => $s->id,
            'code_hash' => crma_hash($hash . '|' . $code), 'expires' => time() + 300,
        ]);
        if (!$saved || $wpdb->query('COMMIT') === false) throw new RuntimeException('Code save');
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        return crma_error('Verification unavailable.', 503);
    }
    // Send outside the transaction to avoid holding the session lock during SMTP.
    crma_mail($email, 'CRM Agent verification code', 'Your verification code: ' . $code . ' (valid for 5 minutes).');
    return ['message' => 'If delivery is available, a verification code will arrive by email.'];
}

function crma_verify_otp($r, $s) {
    global $wpdb;
    if ($s->customer) return crma_error('Verification session already changed.', 409);
    $email = crma_email($r);
    $code = $r->get_param('code');
    if (!$email || !is_string($code) || !preg_match('/^[0-9]{8}$/D', $code)) return crma_error('Invalid verification.');
    $hash = crma_hash($email);
    if (!crma119_otp_allowed('verify', $s, $hash)) return crma_error('Please try later.', 429);
    $otp = crma_table('otp');
    $sessions = crma_table('sessions');
    $customers = crma_table('customers');
    if ($wpdb->query('START TRANSACTION') === false) return crma_error('Verification unavailable.', 503);
    try {
        $locked = $wpdb->get_row($wpdb->prepare("SELECT * FROM $sessions WHERE id=%d AND token=%s AND customer=0 AND expires>%d FOR UPDATE", $s->id, $s->token, time()));
        if (!$locked) {
            if ($wpdb->last_error) throw new RuntimeException('Session lookup');
            $wpdb->query('ROLLBACK');
            return crma_error('Verification session already changed. Start again if needed.', 409);
        }
        $used = $wpdb->query($wpdb->prepare("DELETE FROM $otp WHERE email_hash=%s AND session_id=%d AND code_hash=%s AND expires>%d", $hash, $s->id, crma_hash($hash . '|' . $code), time()));
        if ($used === false) throw new RuntimeException('OTP lookup');
        if ($used !== 1) {
            $wpdb->query('ROLLBACK');
            return crma_error('Invalid or expired verification.');
        }
        $details = crma_encrypt(wp_json_encode([
            'email' => $email,
            'name' => crma_safe_contact($r->get_param('name'), 150),
            'phone' => crma_safe_contact($r->get_param('phone'), 40),
        ]));
        if ($wpdb->query($wpdb->prepare("INSERT IGNORE INTO $customers (email_hash,details,created) VALUES (%s,%s,%d)", $hash, $details, time())) === false) throw new RuntimeException('Customer insert');
        $id = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM $customers WHERE email_hash=%s", $hash));
        if (!$id) throw new RuntimeException('Customer missing');
        $token = bin2hex(random_bytes(32));
        $changed = $wpdb->query($wpdb->prepare("UPDATE $sessions SET token=%s,customer=%d,expires=%d WHERE id=%d AND customer=0 AND token=%s", crma_hash($token), $id, time() + 86400, $s->id, $s->token));
        if ($changed !== 1) throw new RuntimeException('Session changed');
        foreach (['messages', 'events'] as $table) {
            if ($wpdb->update(crma_table($table), ['customer' => $id], ['session_id' => $s->id, 'customer' => 0]) === false) throw new RuntimeException('Session attach');
        }
        if ($wpdb->delete($otp, ['session_id' => $s->id]) === false) throw new RuntimeException('OTP cleanup');
        $s->customer = $id;
        crma_event($s, 'otp_verified');
        if ($wpdb->query('COMMIT') === false) throw new RuntimeException('Commit');
        return ['token' => $token, 'verified' => true];
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        return crma_error('Verification unavailable. Request another code.', 503);
    }
}

function crma14_valid_message($m){
    return is_string($m)&&strlen($m)<=7200&&preg_match('//u',$m)&&
        (function_exists('mb_strlen')?mb_strlen($m,'UTF-8'):preg_match_all('/./us',$m))<=1800;
}
function crma_normal($s){$s=trim(preg_replace('/\s+/u',' ',(string)$s));return function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower($s);}
function crma_gap_topic($m){$m=preg_replace('~https?://\S+|[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}|\+?\d[\d ()-]{6,}\d~iu','[redacted]',$m);$m=sanitize_text_field($m);return function_exists('mb_substr')?mb_substr($m,0,160,'UTF-8'):substr($m,0,160);}
function crma_chat($r,$s){
 global $wpdb;
 $started=microtime(true);$timing=[];$excerpts=[];
 if(!crma_limit('chat:'.$s->id,60,3600)||!crma119_ip('chat',600))return crma_error('Please try later.',429);
 $raw=$r->get_param('message');if(!is_string($raw))return crma_error('Invalid message.');
 $m=trim($raw);if(!$m||!crma14_valid_message($m))return crma_error('Enter a message up to 1,800 characters.');
 $rows=$wpdb->get_results('SELECT id,question,answer FROM '.crma_table('knowledge').' ORDER BY id');
 $cfg=crma_cfg();$cfg['provider']=crma_active_provider($cfg);$answer=null;$engine='native';
 $state=crma122_chat_state($cfg);
 $route=crma122_route($state,$r->get_param('external_ai'),$r->get_param('external_provider'),$state['external_ai']&&crma121_session_consent($s,$cfg['provider']),true);
 $detail='';$catalogue_prices=[];$identity=[];$next_action=null;$used_sources=[];$docs=[];
 if($route==='ai'){
   if(!crma14_ai_allowed($s))$route='rate_limited';
   else{
     $finger=crma118_fingerprint($cfg['provider']);
     $services=crma_catalogue_ai();
     $docs=crma1214_documents($timing);
     $timing['load_ms']=(int)round((microtime(true)-$started)*1000);
     $answer=crma1214_generate($m,$rows,$services,$cfg,crma121_history($s),$docs,$detail,function()use($cfg,$s,$finger){
         $current=crma122_chat_state(crma_cfg());
         return $current['external_ai']&&$current['provider']===$cfg['provider']&&hash_equals($finger,crma118_fingerprint($cfg['provider']))&&crma121_session_consent($s,$cfg['provider'])&&crma14_ai_allowed($s);
     },$catalogue_prices,$identity,$next_action,(int)$s->customer>0,$used_sources,$excerpts,$timing);
     if($answer!==null)$engine=$cfg['provider'];else $route='provider_error';
   }
 }
 crma122_status($cfg['provider'],$route,$route==='provider_error'?$detail:'');
 // No replacement agent message: only validated provider text is returned.
 if($answer===null){
   if($s->customer){$topic=crma_gap_topic($m);$wpdb->query($wpdb->prepare('INSERT IGNORE INTO '.crma_table('gaps').' (topic_hash,customer,topic) VALUES (%s,%d,%s)',crma_hash(crma_normal($topic)),$s->customer,$topic));}
   $event='unanswered';
 }else $event='answered';
 $record=$answer??'';
 if(!crma116_store_turn($s,$m,$record,'agent',$identity))return crma_error('Session changed or message could not be saved.',409);
 if($answer!==null)update_option('crma1212_last_evidence',['at'=>time(),'approved_documents'=>count($docs),'source_ids'=>array_slice($used_sources,0,3)],false);
 crma_event($s,$event);$timing['total_ms']=(int)round((microtime(true)-$started)*1000);$timing['at']=time();$timing['route']=$route;crma1214_record_timing($timing,$cfg['provider']);return ['reference_excerpts'=>$excerpts,'answer'=>$answer,'engine'=>$engine,'route'=>$route,'catalogue_prices'=>$catalogue_prices,'next_action'=>$answer!==null?$next_action:null];
}
// Project records are assigned by the site owner, not the model or visitor.
function crma1210_create_project($quote_id,$title,$status){
 global $wpdb;
 if(!current_user_can('manage_options')||(int)$quote_id<=0||!is_string($title)||!is_string($status))return false;
 $title=trim(sanitize_text_field($title));$status=trim(sanitize_text_field($status));
 if($title===''||$status===''||strlen($title)>200||strlen($status)>200)return false;
 $q=crma_table('quotes');$c=crma_table('customers');$p=crma_table('projects');
 return $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $p (customer,quote_id,title,status) SELECT q.customer,q.id,%s,%s FROM $q q INNER JOIN $c c ON c.id=q.customer WHERE q.id=%d",$title,$status,(int)$quote_id))===1;
}
function crma_private($r,$s){global $wpdb;if(!$s->customer)return crma_error('Verify your email first.',403);$q=crma_table('quotes');$p=crma_table('projects');$m=crma_table('messages');$quotes=$wpdb->get_results($wpdb->prepare("SELECT id,scope,amount,status,expires FROM $q WHERE customer=%d ORDER BY id DESC LIMIT 100",$s->customer),ARRAY_A);foreach($quotes as &$quote){if($quote['status']==='approved_unpaid'&&(int)$quote['expires']>0&&(int)$quote['expires']<time())$quote['status']='expired';}unset($quote);$projects=$wpdb->get_results($wpdb->prepare("SELECT p.id,p.title,p.status,p.quote_id,q.scope FROM $p p INNER JOIN $q q ON q.id=p.quote_id AND q.customer=p.customer WHERE p.customer=%d ORDER BY p.id DESC LIMIT 100",$s->customer),ARRAY_A);$paid=(bool)$wpdb->get_var($wpdb->prepare("SELECT id FROM $q WHERE customer=%d AND status='test_paid' LIMIT 1",$s->customer));$history=$wpdb->get_results($wpdb->prepare("SELECT role,body FROM $m WHERE customer=%d AND role IN ('user','agent','system') AND (session_id=%d OR %d=1) ORDER BY id DESC LIMIT 100",$s->customer,$s->id,(int)$paid),ARRAY_A);foreach($history as &$v)$v['body']=crma_decrypt($v['body']);return ['quotes'=>$quotes,'projects'=>$projects,'history'=>array_reverse($history),'test_checkout'=>crma_payment_ready()];}
function crma14_resume($r,$s){
    global $wpdb;
    if(!crma119_ip('resume',120))return crma_error('Please try later.',429);
    $state=crma122_chat_state(crma_cfg());
    $rows=$wpdb->get_results($wpdb->prepare('SELECT role,body FROM '.crma_table('messages')." WHERE session_id=%d AND customer=%d AND role IN ('user','agent','system') ORDER BY id DESC LIMIT 100",$s->id,$s->customer),ARRAY_A);
    foreach($rows as &$row)$row['body']=crma_decrypt($row['body']);unset($row);
    $res=new WP_REST_Response(['verified'=>(bool)$s->customer,'external_ai'=>$state['external_ai']&&crma121_session_consent($s,$state['provider']),'provider'=>$state['provider'],'history'=>array_reverse($rows)]);
    $res->header('Cache-Control','no-store, private');return $res;
}
function crma_routes(){foreach(['chat_config','start','otp','verify','chat','guided','resume','private','logout','catalogue','recommend','requirements','accept','checkout','payment_verify','payment_status'] as $route){register_rest_route('crm-agent/v1','/'.$route,['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($r)use($route){global $wpdb;if(!crma_ready()||get_option('crma_enabled','0')!=='1'||!is_ssl())return crma_error('Consultation unavailable.',503);if(strlen($r->get_body())>24000)return crma_error('Request too large.',413);try{if($route==='chat_config'){if(!crma119_ip('chat-config',600))return crma_error('Try later.',429);$res=new WP_REST_Response(crma122_chat_state(crma_cfg()));$res->header('Cache-Control','no-store, private');return $res;}if($route==='start')return crma_start($r);$s=crma_session($r);if(!$s)return crma_error('Session expired. Start again.',401);switch($route){case 'resume':return crma14_resume($r,$s);case 'otp':return crma_request_otp($r,$s);case 'verify':return crma_verify_otp($r,$s);case 'chat':return crma_chat($r,$s);case 'guided':return crma116_guided($r,$s);case 'private':return crma_private($r,$s);case 'catalogue':return crma_catalogue_request($r,$s);case 'recommend':return crma_recommend($r,$s);case 'requirements':return crma_requirements($r,$s);case 'accept':return crma_accept($r,$s);case 'checkout':return crma_checkout($r,$s);case 'payment_verify':return crma_payment_verify($r,$s);case 'payment_status':return crma_payment_status($r,$s);case 'logout':$wpdb->delete(crma_table('sessions'),['id'=>$s->id]);return ['ok'=>true];}return crma_error();}catch(Throwable $e){error_log('CRM Agent request failed: '.get_class($e));return crma_error('Request unavailable.',503);}}]);}}
add_filter('rest_post_dispatch',function($response,$server,$request){if(strpos($request->get_route(),'/crm-agent/v1/')===0){$response->header('Cache-Control','private, no-store, max-age=0');$response->header('Pragma','no-cache');$response->header('X-Content-Type-Options','nosniff');}return $response;},10,3);

// Public paging remains bounded. Use cursor rather than offset so removals between
// pages do not skip later items. The extra row detects whether another page exists.
function crma_catalogue($cursor=0){
    global $wpdb;
    if(!is_int($cursor)||$cursor<0)return crma_error('Invalid catalogue cursor.');
    $table=crma_table('services');
    $rows=$wpdb->get_results($wpdb->prepare("SELECT id,title,description FROM $table WHERE id>%d ORDER BY id LIMIT 101",$cursor),ARRAY_A);
    if(!is_array($rows)||!empty($wpdb->last_error))return crma_error('Unable to load services.',503);
    $next=null;if(count($rows)>100){$rows=array_slice($rows,0,100);$next=(int)$rows[count($rows)-1]['id'];}
    return ['services'=>$rows,'next_cursor'=>$next];
}
function crma_catalogue_request($r,$s){
    if(!crma_limit('catalogue:'.$s->id,60,3600)||!crma119_ip('catalogue',600))return crma_error('Try later.',429);
    return crma_catalogue($r->get_param('cursor')??0);
}
// The AI/evaluation/index paths share one bounded, deterministic corpus. Prefer
// recent rows if the explicit admin-visible limit is exceeded; public pages
// and exact-selected-ID quotation snapshots remain available for every item.
function crma_catalogue_ai(){
    global $wpdb;$table=crma_table('services');
    $rows=$wpdb->get_results("SELECT id,title,description,price FROM $table ORDER BY id DESC LIMIT ".CRMA_CATALOGUE_AI_LIMIT,ARRAY_A);
    return is_array($rows)?array_reverse($rows):[];
}
function crma_selected_bundle($ids,$budget){
    global $wpdb;
    if(!is_array($ids)||count($ids)>20||!is_int($budget)||$budget<0||$budget>9999999999)return null;
    foreach($ids as $id)if(!is_int($id)||$id<1)return null;
    $unique=array_values(array_unique($ids));
    if(!$unique)return crma_budget_bundle([],[],$budget);
    $table=crma_table('services');$params=implode(',',array_fill(0,count($unique),'%d'));
    $rows=$wpdb->get_results($wpdb->prepare("SELECT id,title,description,price FROM $table WHERE id IN ($params) ORDER BY id",$unique),ARRAY_A);
    if(!is_array($rows)||!empty($wpdb->last_error))return null;
    return crma_budget_bundle($rows,$unique,$budget);
}

function crma_audit($action,$ok,$actor=0){global $wpdb;$wpdb->insert(crma_table('audit'),['actor'=>(int)$actor,'action'=>substr($action,0,50),'outcome'=>$ok?'ok':'rejected','created'=>time()]);}
function crma_budget_bundle($services,$ids,$budget){if(!is_array($ids)||count($ids)>20||!is_int($budget)||$budget<0||$budget>9999999999)return null;$seen=[];foreach($ids as $id){if(!is_int($id)||$id<1)return null;$seen[$id]=true;}if(!$seen)return ['items'=>[],'total'=>0,'within_budget'=>true];$items=[];$total=0;foreach($services as $service){$id=(int)$service['id'];if(isset($seen[$id])){$items[]=$service;$total+=(int)$service['price'];unset($seen[$id]);}}if($seen)return null;return ['items'=>$items,'total'=>$total,'within_budget'=>$total<=$budget];}
function crma_recommend($r,$s){if(!crma_limit('recommend:'.$s->id,30,3600))return crma_error('Try later.',429);$ids=$r->get_param('service_ids');$budget=$r->get_param('budget');$result=crma_selected_bundle($ids,$budget);if($result===null)return crma_error('Select valid catalogue services and a budget.');crma_event($s,'recommendation_viewed');return ['items'=>array_map(function($item){return ['id'=>$item['id'],'title'=>$item['title']];},$result['items'])];}
function crma_quote_scope($bundle,$terms){$lines=['Approved fixed-price services (INR; applicable taxes included in listed totals):'];foreach($bundle['items'] as $item){$lines[]=$item['title'].' — INR '.number_format((int)$item['price']/100,2,'.','')."\n".$item['description'];}$lines[]="Total: INR ".number_format($bundle['total']/100,2,'.','');$lines[]="Terms:\n".$terms;return implode("\n\n",$lines);}
function crma_requirements($r,$s){global $wpdb;if(!$s->customer)return crma_error('Verify your email before submitting an enquiry.',403);if(!crma_limit('requirements:'.$s->customer,10,3600))return crma_error('Try later.',429);$bundle=crma_selected_bundle($r->get_param('service_ids'),$r->get_param('budget'));if($bundle===null||!$bundle['items'])return crma_error('Select at least one valid service.');$business=crma_safe_contact($r->get_param('business'),200);$detail=crma_safe_contact($r->get_param('detail'),2000);$data=['business'=>$business,'detail'=>$detail,'budget'=>$r->get_param('budget'),'bundle'=>$bundle];$cfg=crma_cfg();$terms=($cfg['quote_terms']??'');$auto=!empty($cfg['auto_quotes'])&&$terms!==''&&$bundle['within_budget']&&$bundle['total']>=100&&$r->get_param('fixed_scope')===true;$request_key=crma_hash('requirements|'.$s->customer.'|'.wp_json_encode([$data,$auto,$terms]));$req=crma_table('requirements');$quotes=crma_table('quotes');if($wpdb->query('START TRANSACTION')===false)return crma_error();try{$insert=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO $req (customer,details,created,request_key) VALUES (%d,%s,%d,%s)",$s->customer,crma_encrypt(wp_json_encode($data)),time(),$request_key));if($insert===false)throw new RuntimeException('Enquiry save');$qid=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $quotes WHERE customer=%d AND request_key=%s",$s->customer,$request_key));if($auto&&$insert===1&&!$qid){$scope=crma_quote_scope($bundle,$terms);if(strlen($scope)<=60000){if(!$wpdb->insert($quotes,['customer'=>$s->customer,'scope'=>$scope,'amount'=>$bundle['total'],'status'=>'approved_unpaid','created'=>time(),'expires'=>time()+86400*max(1,min(30,(int)($cfg['quote_days']??7))),'request_key'=>$request_key]))throw new RuntimeException('Quote save');$qid=(int)$wpdb->insert_id;crma_event($s,'quotation_generated');}}if($insert===1)crma_event($s,'requirements_submitted');if($wpdb->query('COMMIT')===false)throw new RuntimeException('Commit');return ['quote_id'=>$qid?:null,'message'=>$qid?'Your approved fixed-scope quotation is ready in My quotations. Review it before accepting.':'Your requirements are saved for owner review. The estimate is not a final quotation.'];}catch(Throwable $ex){$wpdb->query('ROLLBACK');return crma_error('Unable to save enquiry. Retry safely.',503);}}

// Local AI is an untrusted selector of public FAQs, never an authority for private data, pricing or actions.
