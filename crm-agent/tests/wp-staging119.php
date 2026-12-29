<?php
/**
 * Run with WP-CLI on a NEW disposable local WordPress install only:
 * CRMA119_DISPOSABLE=YES wp eval-file tests/wp-staging119.php
 * This intentionally leaves synthetic records for inspection; destroy the
 * disposable installation afterward. Never run on a live customer site.
 */
if (PHP_SAPI !== 'cli' || !defined('WP_CLI') || !WP_CLI || getenv('CRMA119_DISPOSABLE') !== 'YES') exit(1);
global $wpdb;
if (!function_exists('crma119_otp_allowed') || !crma_ready()) WP_CLI::error('Activate the current CRM Agent build first.');
foreach (['customers','sessions','messages','quotes','payments','projects','otp','limits','services'] as $table) {
    if ((int) $wpdb->get_var('SELECT COUNT(*) FROM '.crma_table($table)) !== 0) WP_CLI::error('Use an empty, disposable CRM installation.');
}
if (get_option('crma119_captcha_secret') || get_option('crma_smtp_secret') || get_option('crma_rzp_id')) WP_CLI::error('Do not use real credentials.');
global $n;$n=0;
function crma119_test_assert($condition,$label) {
    global $n;
    if (!$condition) throw new RuntimeException($label);
    $n++; WP_CLI::log('PASS '.$label);
}
function crma119_test_rest($route,$body=[],$token='') {
    if($route==='otp'&&!isset($body['captcha_token']))$body['captcha_token']=bin2hex(random_bytes(16));
    $r=new WP_REST_Request('POST','/crm-agent/v1/'.$route);
    $r->set_header('Content-Type','application/json');
    if ($token!=='') $r->set_header('X-CRMA-Session',$token);
    $r->set_body(wp_json_encode($body));
    $response=rest_do_request($r);
    return [$response->get_status(),$response->get_data()];
}
crma119_test_assert(crma_active_provider(crma_cfg())==='rules','fresh installation uses native provider');
crma119_test_assert(crma118_secret('gemini')===''&&crma118_secret('openai')==='','fresh installation contains no API keys');
crma119_test_assert(get_option('crma_enabled','0')==='0','fresh installation does not deploy public chat');
crma119_test_assert(crma124_site_title()===get_bloginfo('name','raw'),'current WordPress site title detected');
$old = get_option('crma_enabled','0');
$old_checkout = get_option('crma_test_checkout','0');
$old_proxy = get_option('crma119_trusted_proxies',[]);
$old_captcha = get_option('crma119_captcha',[]);
$old_secret=get_option('crma119_captcha_secret','');
$old_limits=get_option('crma14_security_limits',[]);
$captcha_mock=function($pre,$args,$url){if($url!=='https://challenges.cloudflare.com/turnstile/v0/siteverify')return $pre;return ['response'=>['code'=>200],'body'=>wp_json_encode(['success'=>true,'action'=>'crma_otp','hostname'=>wp_parse_url(home_url('/'),PHP_URL_HOST)])];};
add_filter('pre_http_request',$captcha_mock,10,3);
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
    update_option('crma119_captcha',['enabled'=>true,'sitekey'=>'synthetic'],false);
    update_option('crma119_captcha_secret',crma_encrypt('synthetic-secret'),false);
    update_option('crma14_security_limits',['ai_hour'=>400,'ai_ip'=>100],false);
    update_option('crma_enabled','1',false);
    update_option('crma_test_checkout','0',false);
    $tokens=[];
    for($i=0;$i<35;$i++){
        [$status,$data]=crma119_test_rest('start',['consent'=>true]);
        crma119_test_assert($status===200&&!empty($data['token']),'shared IP session '.$i);
        $tokens[]=$data['token'];
    }
    // Test the real chat REST path using a synthetic Gemini transport.
    $wpdb->insert(crma_table('documents'),['title'=>'Poster design','body'=>crma_encrypt(wp_json_encode(['format'=>'crma-document-v1','text'=>'Approved poster artwork for Instagram campaigns.'])),'created'=>time()]);
    $doc_id=(int)$wpdb->insert_id;
    $body=$wpdb->get_var($wpdb->prepare('SELECT body FROM '.crma_table('documents').' WHERE id=%d',$doc_id));
    crma119_test_assert(crma121_doc_approval($doc_id,hash('sha256',$body),true),'reviewed knowledge activated');
    // Owner changes the reference. The exact new revision, not the old text, is sent to the provider.
    $admin=get_users(['role'=>'administrator','number'=>1]);wp_set_current_user($admin[0]->ID);
    crma119_test_assert(crma1212_edit_document($doc_id,hash('sha256',$body),'Poster design updated','Approved poster artwork for Instagram campaigns. UPDATED-SYNTHETIC-REFERENCE','business',true),'edit and approve atomically');
    crma119_test_assert(!crma1212_edit_document($doc_id,hash('sha256',$body),'Stale title','Stale text','other',true),'stale edit rejected');
    $updated=crma121_approved_documents();
    $timing=[];$fast=crma1214_documents($timing);
    crma119_test_assert(count($fast)===count($updated)&&strpos($fast[0]['text'],'UPDATED-SYNTHETIC-REFERENCE')!==false,'fast retrieval verifies current revision');
    $timing=[];$cached=crma1214_documents($timing);
    crma119_test_assert($fast===$cached&&$timing['cache_hits']===count($cached),'encrypted approved document cache hit');

    crma119_test_assert(count($updated)===1&&strpos($updated[0]['text'],'UPDATED-SYNTHETIC-REFERENCE')!==false,'new approved text read from DB');
    // Real DB Drive snapshot creation and refresh, no live credentials or remote writes.
    $drive=['format'=>'crma-document-v1','source'=>'google_drive','source_id'=>'SyntheticDrive1234','resource_key'=>'0-Synthetic','modified'=>'2026-12-01T00:00:00Z','name'=>'guide.txt','extension'=>'txt','original'=>base64_encode('Original Drive guide'),'text'=>'Original Drive guide','category'=>'business'];
    crma119_test_assert(crma1212_store_drive($drive),'Drive snapshot inserted');
    $drive_id=(int)$wpdb->insert_id;
    $drive_body=$wpdb->get_var($wpdb->prepare('SELECT body FROM '.crma_table('documents').' WHERE id=%d',$drive_id));
    crma119_test_assert(crma121_doc_approval($drive_id,hash('sha256',$drive_body),true),'Drive snapshot approved');
    crma119_test_assert(crma1212_store_drive($drive,$drive_id,hash('sha256',$drive_body))&&count(crma121_approved_documents())===2,'unchanged Drive refresh retains approval');
    $drive['modified']='2026-12-02T00:00:00Z';$drive['text']='New Drive guide';$drive['original']=base64_encode($drive['text']);
    crma119_test_assert(crma1212_store_drive($drive,$drive_id,hash('sha256',$drive_body))&&count(crma121_approved_documents())===1,'changed Drive refresh updates same row and revokes old approval');
    $timing=[];$fast=crma1214_documents($timing);crma119_test_assert(count($fast)===1&&$fast[0]['id']===$doc_id,'revoked Drive revision excluded from fast retrieval');
    $new_body=$wpdb->get_var($wpdb->prepare('SELECT body FROM '.crma_table('documents').' WHERE id=%d',$drive_id));
    crma119_test_assert(crma_doc_decode(crma_decrypt($new_body))['text']==='New Drive guide','Drive refresh stores new text');
    // Mock the official Drive transport, including link resource-key header.
    $rsa=openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);openssl_pkey_export($rsa,$private_key);
    update_option('crma_google_key',crma_encrypt(wp_json_encode(['client_email'=>'synthetic@example.test','private_key'=>$private_key])),false);
    $drive_http=function($pre,$args,$url){
        $body=null;
        if($url==='https://oauth2.googleapis.com/token')$body=wp_json_encode(['access_token'=>'synthetic-token']);
        elseif(strpos($url,'https://www.googleapis.com/drive/v3/files/LinkShared123456?')===0||strpos($url,'https://www.googleapis.com/drive/v3/files/LinkShared123456/export?')===0){
            crma119_test_assert(($args['headers']['X-Goog-Drive-Resource-Keys']??'')==='LinkShared123456/0-Synthetic','Drive sharing resource key forwarded only to Google API');
            crma119_test_assert(($args['headers']['Authorization']??'')==='Bearer synthetic-token','read-only Google authorization forwarded');
            $body=strpos($url,'/export?')!==false?'Public synthetic Drive reference':wp_json_encode(['id'=>'LinkShared123456','name'=>'Guide','mimeType'=>'application/vnd.google-apps.document','modifiedTime'=>'2026-12-01T00:00:00Z']);
        }
        if($body===null)return $pre;
        return ['headers'=>[],'body'=>$body,'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
    };
    add_filter('pre_http_request',$drive_http,10,3);
    crma119_test_assert(crma_drive_import('https://docs.google.com/document/d/LinkShared123456/edit?usp=sharing&resourcekey=0-Synthetic','business'),'shared Google Docs import uses official read-only API');
    remove_filter('pre_http_request',$drive_http,10);delete_option('crma_google_key');
    $public_http=function($pre,$args,$url){
        if(strpos($url,'https://docs.google.com/document/d/PublicDocs123456/export?format=txt')!==0)return $pre;
        crma119_test_assert(empty($args['headers']['Authorization'])&&empty($args['cookies']),'keyless import sends no credential or cookies');
        return ['headers'=>['content-type'=>'text/plain','content-disposition'=>'attachment; filename="public-guide.txt"'],'body'=>'KEYLESS-DRIVE-SYNTHETIC','response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
    };
    add_filter('pre_http_request',$public_http,10,3);
    crma119_test_assert(crma_drive_import('https://docs.google.com/document/d/PublicDocs123456/edit','business',0,0,'','public'),'public link imported without Google credential');
    $public_id=(int)$wpdb->insert_id;
    $public_body=$wpdb->get_var($wpdb->prepare('SELECT body FROM '.crma_table('documents').' WHERE id=%d',$public_id));
    crma119_test_assert(crma_doc_decode(crma_decrypt($public_body))['text']==='KEYLESS-DRIVE-SYNTHETIC','public link saved in knowledge database');
    crma119_test_assert(crma1213_public_host('https://docs.google.com/document/d/PublicDocs123456/export?format=txt'),'canonical Google export allowed');
    crma119_test_assert(crma1212_refresh_drive($public_id,hash('sha256',$public_body)),'public link refresh without API key');
    // Scheduled subscription uses the same keyless public transport and leaves new revisions private.
    crma119_test_assert(crma14_sync_save('https://docs.google.com/document/d/PublicDocs123456/edit',true,'business'),'owner authorizes background sync');
    crma119_test_assert(wp_next_scheduled('crma14_drive_tick')!==false,'WP-Cron subscription scheduled');
    crma119_test_assert(crma14_drive_sync_step(),'background unchanged file step');
    $state=crma14_sync_read('crma14_sync_state');crma119_test_assert($state['phase']==='done'&&$state['unchanged']===1&&$state['imported']===0,'unchanged file not duplicated');
    remove_filter('pre_http_request',$public_http,10);
    crma119_test_assert(crma121_doc_approval($public_id,hash('sha256',$public_body),true),'public reference approved before changed background revision');
    $changed_http=function($pre,$args,$url){
        if(strpos($url,'https://docs.google.com/document/d/PublicDocs123456/export?format=txt')!==0)return $pre;
        return ['headers'=>['content-type'=>'text/plain','content-disposition'=>'attachment; filename="public-guide.txt"'],'body'=>'UPDATED-KEYLESS-DRIVE-SYNTHETIC','response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
    };
    add_filter('pre_http_request',$changed_http,10,3);
    $state['finished']=time()-86401;crma14_sync_write('crma14_sync_state',$state);
    crma119_test_assert(crma14_drive_sync_step(),'changed public source creates private snapshot');
    $state=crma14_sync_read('crma14_sync_state');crma119_test_assert($state['imported']===1&&!isset(get_option('crma121_approved_docs',[])[$public_id]),'background sync revokes stale approval without approving replacement');
    remove_filter('pre_http_request',$changed_http,10);
    crma119_test_assert(crma14_sync_save('',false,'other')&&!wp_next_scheduled('crma14_drive_tick'),'disable removes subscription and scheduled event');

    wp_set_current_user(0);
    $wpdb->insert(crma_table('documents'),['title'=>'Poster design private','body'=>crma_encrypt(wp_json_encode(['format'=>'crma-document-v1','text'=>'PRIVATE-SYNTHETIC-MARKER'])),'created'=>time()]);
    crma119_test_assert(crma118_save_profile('gemini','test-model','','synthetic-test-key'),'synthetic Gemini profile saved');
    crma119_test_assert(crma118_activate('gemini',true),'synthetic Gemini activation');
    wp_set_current_user($admin[0]->ID);
    crma119_test_assert(crma14_embedding_save(true),'owner enables embeddings with current Gemini key');
    $embedding_http=function($pre,$args,$url){
        if(strpos($url,'https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-001:batchEmbedContents')!==0)return $pre;
        $payload=json_decode($args['body'],true);$vectors=[];foreach($payload['requests'] as $r){$text=$r['content']['parts'][0]['text'];crma119_test_assert(strpos($text,'PRIVATE-SYNTHETIC-MARKER')===false&&strpos($text,'UPDATED-KEYLESS-DRIVE-SYNTHETIC')===false,'index excludes private documents');$v=array_fill(0,768,0.0);$v[0]=1.0;$vectors[]=['values'=>$v];}
        return ['headers'=>[],'body'=>wp_json_encode(['embeddings'=>$vectors]),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
    };
    add_filter('pre_http_request',$embedding_http,10,3);
    crma119_test_assert(crma14_index_step(),'synthetic embedding index builds');
    $cfg=crma_cfg();$cfg['provider']=crma_active_provider($cfg);
    crma119_test_assert(crma14_index_ready($cfg,crma14_all_sources())!==null,'approved current index ready');
    remove_filter('pre_http_request',$embedding_http,10);
    crma119_test_assert(crma14_embedding_save(false)&&!get_option('crma14_embedding_index'),'disable deletes cached embeddings');
    $wpdb->insert(crma_table('documents'),['title'=>'Synthetic approved pricing','body'=>crma_encrypt(wp_json_encode(['format'=>'crma-document-v1','text'=>'PRICE | Poster artwork | INR 1,234 per artwork | Indicative rate; confirm scope and tax.'])),'created'=>time()]);
    $price_id=(int)$wpdb->insert_id;
    $price_body=$wpdb->get_var($wpdb->prepare('SELECT body FROM '.crma_table('documents').' WHERE id=%d',$price_id));
    crma119_test_assert(crma121_doc_approval($price_id,hash('sha256',$price_body),true),'synthetic price document approved');
    wp_set_current_user(0);
    $model_calls=0;
    $fake_model=function($pre,$args,$url)use(&$model_calls,$doc_id,$price_id){
        if(strpos($url,'https://generativelanguage.googleapis.com/')!==0)return $pre;
        $model_calls++;
        $payload=json_decode($args['body'],true);
        $input=$payload['contents'][0]['parts'][0]['text']??'';
        $data=json_decode($input,true);
        crma119_test_assert(strpos($input,'PRIVATE-SYNTHETIC-MARKER')===false,'unapproved document excluded from provider payload');
        if(isset($data['instruction'])){
            crma119_test_assert(!isset($data['approved_sources'])&&!isset($data['records']),'guided prompt sends no private records or documents');
            $response=wp_json_encode(['intent'=>'clarify','reply'=>'உங்கள் வணிகத்தின் பெயர் என்ன?','sources'=>[]]);
        }elseif(isset($data['candidate_reply'])){
            crma119_test_assert(!isset($data['history'])&&!isset($data['approved_sources']),'review isolated from history and documents');
            $response=wp_json_encode(['language_matches'=>true,'meaning_preserved'=>true]);
        }elseif(isset($data['semantic_draft'])){
            crma119_test_assert(!isset($data['history'])&&!isset($data['approved_sources']),'renderer isolated from history and documents');
            $response=wp_json_encode(['language'=>'English','reply'=>$data['semantic_draft'],'meaning_preserved'=>true]);
        }elseif(isset($data['approved_sources'])){
            crma119_test_assert(strpos($input,'Approved poster artwork')!==false&&strpos($input,'UPDATED-SYNTHETIC-REFERENCE')!==false&&strpos($input,'New Drive guide')===false,'updated approved document reached provider payload; unapproved refreshed Drive excluded');
            if(($data['message']??'')==='How much does poster artwork cost?'){
                crma119_test_assert(strpos($input,'reference_price')!==false&&strpos($input,'INR 1,234 per artwork')!==false,'approved structured pricing reaches provider');
                $response=wp_json_encode(['intent'=>'clarify','reply'=>'What is the artwork for?','sources'=>[],'price_request'=>true,'language'=>'English','script'=>'Latin','explicit'=>false,'target_is_english'=>true]);
            }elseif(($data['message']??'')==='Instagram poster, three artworks, food promotion, next Friday. What is the price?'){
                $response=wp_json_encode(['intent'=>'answer','reply'=>'The indicative rate is [[RATE:d'.$price_id.'p0]].','sources'=>['d'.$price_id.'p0'],'price_request'=>true,'requirements_ready'=>true,'requirement_evidence'=>['deliverable'=>'Instagram poster','scope'=>'three artworks','purpose'=>'food promotion','timeline'=>'next Friday'],'language'=>'English','script'=>'Latin','explicit'=>false,'target_is_english'=>true]);
            }else $response=wp_json_encode(['identity'=>strpos($input,'My name is Mira Rao')!==false?['name'=>'Mira Rao','business'=>'Cedar Studio']:[],'intent'=>'answer','reply'=>'We create poster artwork for Instagram campaigns. What format would you prefer?','sources'=>['d'.$doc_id.'p0'],'next_action'=>'enquiry','language'=>'English','script'=>'Latin','explicit'=>false,'target_is_english'=>true]);
        }else{
            crma119_test_assert(array_keys($data)===['message'],'language detector received current message alone');
            $response=wp_json_encode(['language'=>'English','script'=>'Latin','explicit'=>false,'target_is_english'=>true]);
        }
        return ['headers'=>[],'body'=>wp_json_encode(['candidates'=>[['content'=>['parts'=>[['text'=>$response]]]]]]),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
    };
    add_filter('pre_http_request',$fake_model,10,3);
    try{
        [$status,$live]=crma119_test_rest('chat_config');
        crma119_test_assert($status===200&&$live['external_ai']===true&&$live['provider']==='gemini','fresh public config exposes active provider, not key');
        [$status,$rejected]=crma119_test_rest('start',['consent'=>true,'external_ai'=>true,'external_provider'=>'gemini','external_policy'=>'stale']);
        crma119_test_assert($status===409,'stale policy cannot authorize external AI');
        [$status,$new]=crma119_test_rest('start',['notice_action'=>'continue-v1','external_ai'=>true,'external_provider'=>'gemini','external_policy'=>$live['policy']]);
        crma119_test_assert($status===200&&$new['external_ai']===true,'session created by continuing after privacy notice');
        [$status,$reply]=crma119_test_rest('chat',['message'=>'Good morning, I need poster designs','external_ai'=>true,'external_provider'=>'gemini'],$new['token']);
        crma119_test_assert($status===200&&$reply['engine']==='gemini'&&$reply['route']==='ai'&&$reply['answer']==='We create poster artwork for Instagram campaigns. What format would you prefer?','actual chat route returns provider reply without document dump');
        $evidence=get_option('crma1212_last_evidence',[]);crma119_test_assert(($evidence['source_ids']??[])===['d'.$doc_id.'p0'],'admin evidence records cited document passage');
        crma119_test_assert($model_calls===1,'single grounded provider request on small corpus');
        crma119_test_assert(($reply['next_action']??null)==='enquiry','model suggested contextual action returned');
        crma119_test_assert((int)$wpdb->get_var("SELECT COUNT(*) FROM ".crma_table('events')." WHERE name='notice_continued'")===1,'notice continuation recorded');
        [$status,$reply]=crma119_test_rest('chat',['message'=>'poster designs','external_ai'=>true,'external_provider'=>'gemini'],$tokens[2]);
        crma119_test_assert($status===200&&$reply['route']==='consent_required'&&$reply['engine']==='native'&&$reply['answer']===null&&$model_calls===1,'old session cannot silently send to external provider');
        [$status,$reply]=crma119_test_rest('chat',['message'=>'poster designs','external_ai'=>true,'external_provider'=>'openai'],$new['token']);
        crma119_test_assert($status===200&&$reply['route']==='provider_changed'&&$reply['answer']===null&&$model_calls===1,'stale provider cannot route externally');
        crma119_test_assert((int)$wpdb->get_var('SELECT COUNT(*) FROM '.crma_table('messages'))===4,'one AI reply and three user messages persisted without fabricated replies');
        [$status,$intro]=crma119_test_rest('chat',['message'=>'My name is Mira Rao, my business is Cedar Studio.','external_ai'=>true,'external_provider'=>'gemini'],$new['token']);
        crma119_test_assert($status===200&&$intro['route']==='ai','AI introduction persisted');
        [$status,$price_reply]=crma119_test_rest('chat',['message'=>'How much does poster artwork cost?','external_ai'=>true,'external_provider'=>'gemini'],$new['token']);
        crma119_test_assert($status===200&&$price_reply['route']==='ai'&&$price_reply['answer']==='What is the artwork for?'&&$price_reply['reference_excerpts']===[]&&$price_reply['catalogue_prices']===[],'incomplete brief never displays a price');
        [$status,$price_reply]=crma119_test_rest('chat',['message'=>'Instagram poster, three artworks, food promotion, next Friday. What is the price?','external_ai'=>true,'external_provider'=>'gemini'],$new['token']);
        crma119_test_assert($status===200&&$price_reply['route']==='ai'&&strpos($price_reply['answer'],'INR 1,234 per artwork')!==false&&$price_reply['reference_excerpts']===[]&&$price_reply['catalogue_prices']===[],'complete brief returns approved price within AI bubble');
        $price_record=$wpdb->get_var("SELECT body FROM ".crma_table('messages')." WHERE role='agent' ORDER BY id DESC LIMIT 1");
        crma119_test_assert(strpos(crma_decrypt($price_record),'INR 1,234 per artwork')!==false,'displayed rate retained in encrypted history');
        [$status,$guide]=crma119_test_rest('guided',['kind'=>'enquiry','message'=>''],$new['token']);
        crma119_test_assert($status===200&&$guide['route']==='ai'&&$guide['answer']==='உங்கள் வணிகத்தின் பெயர் என்ன?','guided prompt is actual provider text');
        [$status]=crma119_test_rest('guided',['kind'=>'enquiry','message'=>''],$tokens[2]);
        crma119_test_assert($status===409,'old session cannot send guided prompt without consent');
        $saved_captcha=get_option('crma119_captcha',[]);
        update_option('crma119_captcha',['enabled'=>false],false);
        try{
            for($i=0;$i<12;$i++){
                [$status,$session]=crma119_test_rest('start',['notice_action'=>'continue-v1','external_ai'=>true,'external_provider'=>'gemini','external_policy'=>$live['policy']]);
                crma119_test_assert($status===200&&!empty($session['token']),'unconfigured CAPTCHA does not block normal chat start '.$i);
            }
        }finally{update_option('crma119_captcha',$saved_captcha,false);}

    }finally{
        remove_filter('pre_http_request',$fake_model,10);
        crma118_save_profile('gemini','','','',true);
    }
    // No API and blocked requests must not create an assistant message.
    [$status,$noai]=crma119_test_rest('chat',['message'=>'Hello'],$tokens[4]);
    crma119_test_assert($status===200&&$noai['answer']===null,'no scripted greetings without AI');
    [$status,$blocked]=crma119_test_rest('chat',['message'=>'What is the weather?'],$tokens[4]);
    crma119_test_assert($status===200&&$blocked['answer']===null,'blocked request never fabricates assistant text');
    // Identity metadata originates from model extraction, validated against the visitor turn and encrypted within the session.
    [$status]=crma119_test_rest('chat',['message'=>'My name is Mira Rao, my business is Cedar Studio.'],$tokens[3]);
    crma119_test_assert($status===200,'anonymous introduction stored');
    $session_id=(int)$wpdb->get_var($wpdb->prepare('SELECT id FROM '.crma_table('sessions').' WHERE token=%s',crma_hash($new['token'])));
    $other_id=(int)$wpdb->get_var($wpdb->prepare('SELECT id FROM '.crma_table('sessions').' WHERE token=%s',crma_hash($tokens[4])));
    crma119_test_assert(crma128_session_labels($session_id)===['name'=>'','business'=>''],'non-admin cannot derive identity labels');
    $old_user=get_current_user_id();$admins=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']);wp_set_current_user((int)$admins[0]);
    try{
      crma119_test_assert(crma128_session_labels($session_id)===['name'=>'Mira Rao','business'=>'Cedar Studio'],'admin sees provider-extracted validated identity');
      crma119_test_assert(crma128_session_labels($other_id)===['name'=>'','business'=>''],'identity remains isolated to original session');
      ob_start();try{crma116_history();$inbox=ob_get_contents();}finally{ob_end_clean();}
      crma119_test_assert(strpos($inbox,'Mira Rao')!==false&&strpos($inbox,'Cedar Studio')!==false,'names and business visible in conversation inbox');
    }finally{wp_set_current_user($old_user);}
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
    // The service catalogue can exceed one page. All amounts are synthetic;
    // no customer-supplied amount or hidden page boundary may affect snapshots.
    $service_ids=[];for($i=0;$i<102;$i++){
        $title=$i===101?'Unique turquoise packaging fixture':'Synthetic catalogue item '.$i;
        if(!$wpdb->insert(crma_table('services'),['title'=>$title,'description'=>'Synthetic approved scope','price'=>$i===101?25000:10000]))throw new RuntimeException('Catalogue fixture failed');
        $service_ids[]=(int)$wpdb->insert_id;
    }
    $first=$service_ids[0];$late=$service_ids[101];
    // Same knowledge library includes pricing and documents with separate record identities.
    $wpdb->insert(crma_table('documents'),['title'=>'Unique turquoise packaging fixture — reference','body'=>crma_encrypt(wp_json_encode(['format'=>'crma-document-v1','text'=>'Synthetic private pricing reference','category'=>'pricing'])),'created'=>time()]);
    $library_doc=(int)$wpdb->insert_id;
    try{
        $combined=crma_library_query('Unique turquoise packaging fixture','all',0);
        crma119_test_assert($combined['count']===2&&count($combined['rows'])===2&&in_array('rate',array_column($combined['rows'],'kind'),true)&&in_array('document',array_column($combined['rows'],'kind'),true),'unified title search includes document and fixed price');
        $rates=crma_library_query('Unique turquoise packaging fixture','rate',0);
        $documents=crma_library_query('Unique turquoise packaging fixture','document',0);
        crma119_test_assert($rates['count']===1&&(int)$rates['rows'][0]['id']===$late&&(int)$rates['rows'][0]['price']===25000&&$documents['count']===1&&(int)$documents['rows'][0]['id']===$library_doc,'library filters do not mix approval identities or fixed prices');
        $last=crma_library_query('Synthetic catalogue item','rate',9999);
        crma119_test_assert($last['count']===101&&$last['offset']===100&&count($last['rows'])===1,'unified library pagination clamps oversized offsets');
    }finally{$wpdb->delete(crma_table('documents'),['id'=>$library_doc]);}
    [$status,$page]=crma119_test_rest('catalogue',[],$verified);
    crma119_test_assert($status===200&&count($page['services'])===100&&$page['next_cursor']===$service_ids[99],'public catalogue page one has bounded rows and next cursor');
    [$status,$page2]=crma119_test_rest('catalogue',['cursor'=>$page['next_cursor']],$verified);
    crma119_test_assert($status===200&&array_map('intval',array_column($page2['services'],'id'))===array_slice($service_ids,100)&&$page2['next_cursor']===null,'public catalogue page two includes late records without duplicates');
    [$status]=crma119_test_rest('catalogue',['cursor'=>-1],$verified);
    crma119_test_assert($status===400,'invalid catalogue cursor rejected');
    $ai_services=crma_catalogue_ai();$ranked=crma1214_rank(crma121_sources('',[],[],$ai_services,[]),'turquoise packaging fixture','',[]);
    crma119_test_assert(count($ai_services)===102&&$ranked[0]['id']==='s'.$late,'AI retrieval can rank approved service beyond oldest hundred');
    [$status,$bundle]=crma119_test_rest('recommend',['service_ids'=>[$late,$first,$late],'budget'=>35000],$verified);
    crma119_test_assert($status===200&&!isset($bundle['total'],$bundle['within_budget'])&&array_map('intval',array_column($bundle['items'],'id'))===[$first,$late],'recommendation queries selected IDs across pages, canonical order and deduplication');
    [$status]=crma119_test_rest('recommend',['service_ids'=>[$late,$late+99999],'budget'=>35000],$verified);
    crma119_test_assert($status===400,'recommendation rejects unknown IDs instead of partial totals');
    $old_config=crma_cfg();update_option('crma_config',array_merge($old_config,['auto_quotes'=>true,'quote_terms'=>'Synthetic fixed scope','quote_days'=>7]),false);
    try{
        $request=['service_ids'=>[$late,$first],'budget'=>35000,'business'=>'Synthetic business','detail'=>'Synthetic catalogue request','fixed_scope'=>true];
        [$status,$made]=crma119_test_rest('requirements',$request,$verified);
        $qid=(int)($made['quote_id']??0);$snapshot=$wpdb->get_row($wpdb->prepare('SELECT scope,amount,status FROM '.crma_table('quotes').' WHERE id=%d',$qid));
        crma119_test_assert($status===200&&$qid>0&&$snapshot&&(int)$snapshot->amount===35000&&$snapshot->status==='approved_unpaid'&&strpos($snapshot->scope,'Unique turquoise packaging fixture')!==false,'requirements generate immutable selected-ID quotation snapshot beyond first page');
        $request['service_ids']=[$first,$late];[$status,$same]=crma119_test_rest('requirements',$request,$verified);
        crma119_test_assert($status===200&&(int)$same['quote_id']===$qid,'reordered selected IDs retain request idempotency');
        $wpdb->update(crma_table('services'),['price'=>99999],['id'=>$late]);
        $unchanged=$wpdb->get_row($wpdb->prepare('SELECT scope,amount,status FROM '.crma_table('quotes').' WHERE id=%d',$qid));
        crma119_test_assert($unchanged==$snapshot,'later catalogue changes do not alter saved quote');
        $wpdb->delete(crma_table('quotes'),['id'=>$qid]);
    }finally{update_option('crma_config',$old_config,false);foreach($service_ids as $id)$wpdb->delete(crma_table('services'),['id'=>$id]);}
    // Owner-created project uses an existing quote and the verified customer's ID.
    $customer=(int)$wpdb->get_var($wpdb->prepare('SELECT customer FROM '.crma_table('sessions').' WHERE token=%s',crma_hash($verified)));
    crma119_test_assert($customer>0,'verified customer ID present');
    $wpdb->insert(crma_table('quotes'),['customer'=>$customer,'scope'=>'Synthetic private project scope','amount'=>120000,'status'=>'approved_unpaid','created'=>time(),'expires'=>time()+3600]);
    $quote=(int)$wpdb->insert_id;
    crma119_test_assert(!crma1210_create_project($quote,'Unauthorized','Status'),'non-admin cannot create project');
    $old_user=get_current_user_id();wp_set_current_user((int)$admins[0]);
    try{
        crma119_test_assert(crma1210_create_project($quote,'Synthetic private project','Design review'),'owner can assign project to verified customer quote without payment');
        crma119_test_assert(!crma1210_create_project($quote,'Duplicate','Status'),'duplicate quote project refused');
        crma119_test_assert(!crma1210_create_project(999999999,'Invalid quote','Status'),'nonexistent quote refused');
    }finally{wp_set_current_user($old_user);}
    [$status,$resume]=crma119_test_rest('resume',[],$verified);crma119_test_assert($status===200&&$resume['verified']===true,'verified session resumes');
    [$status]=crma119_test_rest('resume',[],str_repeat('a',64));crma119_test_assert($status===401,'unknown session cannot resume');
    [$status,$records]=crma119_test_rest('private',[],$verified);
    crma119_test_assert($status===200&&count($records['projects'])===1&&$records['projects'][0]['title']==='Synthetic private project'&&$records['projects'][0]['scope']==='Synthetic private project scope'&&$records['projects'][0]['status']==='Design review','verified owner sees project title, status and scope before payment');
    crma119_test_assert($records['quotes'][0]['status']==='approved_unpaid','manual project does not mark payment as received');
    [$status]=crma119_test_rest('private',[],$tokens[5]);
    crma119_test_assert($status===403,'unverified visitor cannot retrieve projects');
    $other_email='synthetic-two@example.test';
    [$status]=crma119_test_rest('otp',['email'=>$other_email],$tokens[6]);crma119_test_assert($status===200,'second synthetic email code requested');
    [$status,$other_verified]=crma119_test_rest('verify',['email'=>$other_email,'code'=>$codes[$other_email]],$tokens[6]);
    crma119_test_assert($status===200,'second customer verified');
    [$status,$other_records]=crma119_test_rest('private',[],$other_verified['token']);
    crma119_test_assert($status===200&&empty($other_records['projects'])&&empty($other_records['quotes']),'other verified customer cannot retrieve first customer records');
    // These are disposable synthetic commercial fixtures, remove before the existing erasure test.
    $wpdb->delete(crma_table('projects'),['quote_id'=>$quote]);$wpdb->delete(crma_table('quotes'),['id'=>$quote]);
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
    remove_filter('pre_http_request',$captcha_mock,10);
    update_option('crma119_captcha_secret',$old_secret,false);
    update_option('crma14_security_limits',$old_limits,false);
    update_option('crma_enabled',$old,false);
    update_option('crma_test_checkout',$old_checkout,false);
    update_option('crma119_trusted_proxies',$old_proxy,false);
    update_option('crma119_captcha',$old_captcha,false);
    if($old_https===null)unset($_SERVER['HTTPS']);else $_SERVER['HTTPS']=$old_https;
    if($old_ip===null)unset($_SERVER['REMOTE_ADDR']);else $_SERVER['REMOTE_ADDR']=$old_ip;
}
