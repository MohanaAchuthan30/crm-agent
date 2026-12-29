<?php
if(!defined('ABSPATH')) exit;

// Each profile has its own encrypted credential. The legacy key is imported only
// for its original provider, never copied to a different provider.
function crma118_external(){return array_diff_key(crma_providers(),['rules'=>1,'browser'=>1]);}
function crma118_profiles(){
    $saved=get_option('crma118_profiles',null);
    if(is_array($saved))return array_intersect_key($saved,crma118_external());
    $cfg=crma_cfg();$id=$cfg['provider']??'rules';$key=get_option('crma_ai_key','');
    return isset(crma118_external()[$id])&&is_string($key)&&$key!==''?[$id=>['key'=>$key,'model'=>$cfg['model']??'','custom_url'=>$cfg['custom_url']??'']]:[];
}
function crma118_preserve_legacy(){
    if(is_array(get_option('crma118_profiles',null)))return;
    $cfg=crma_cfg();$key=get_option('crma_ai_key','');
    if(!isset(crma118_external()[$cfg['provider']??'rules'])&&is_string($key)&&$key!=='')update_option('crma118_unassigned',$key,false);
}
function crma118_profile($id){$p=crma118_profiles();return is_array($p[$id]??null)?$p[$id]:[];}
function crma118_model_valid($id,$model){return is_string($model)&&strlen($model)<=100&&($id==='openrouter'?crma_free_router_model($model):($id==='gemini'?preg_match('~^(?:models/)?[A-Za-z0-9._-]+$~D',$model):preg_match('/^[A-Za-z0-9._\/-]{1,100}$/D',$model)));}
function crma118_activate($id,$consent){
    $cfg=crma_cfg();
    if(!isset(crma_providers()[$id]))return false;
    // Persist current profile before changing the legacy active provider.
    crma118_preserve_legacy();update_option('crma118_profiles',crma118_profiles(),false);
    if(isset(crma118_external()[$id])){
        $p=crma118_profile($id);
        if(!$consent||empty($p['key'])||!crma_decrypt($p['key'])||!crma118_model_valid($id,$p['model']??null)||($id==='custom'&&!crma_custom_url($p['custom_url']??'')))return false;
        $cfg['model']=$p['model'];$cfg['custom_url']=$id==='custom'?$p['custom_url']:'';
        update_option('crma_ai_key',$p['key'],false);
    }else{delete_option('crma_ai_key');}
    $cfg['provider']=$id;$cfg['v116_provider_optin']=true;$cfg['ai_consent']=isset(crma118_external()[$id])&&$consent;$cfg['ai_generation_optin']=isset(crma118_external()[$id])&&$consent;
    update_option('crma_config',$cfg,false);return true;
}
function crma118_save_profile($id,$model,$url,$key,$remove=false){
    if(!isset(crma118_external()[$id]))return false;
    crma118_preserve_legacy();$profiles=crma118_profiles();$old=crma118_profile($id);
    if($remove){
        unset($profiles[$id]);update_option('crma118_profiles',$profiles,false);
        if((crma_cfg()['provider']??'')===$id)crma118_activate('rules',false);
        return true;
    }
    if($id==='gemini'&&is_string($model))$model=preg_replace('~^models/~','',$model);
    if(!crma118_model_valid($id,$model))return false;
    if($id==='custom'){
        $url=crma_custom_url($url);if(!$url)return false;
        if(!empty($old['key'])&&($old['custom_url']??'')!==$url&&$key==='')return false;
    }else $url='';
    if($key!==''&&(!is_string($key)||strlen($key)>500||preg_match('/[\x00-\x20\x7f]/',$key)))return false;
    $cipher=$key!==''?crma_encrypt($key):($old['key']??'');
    if($cipher===''||!crma_decrypt($cipher))return false;
    $profiles[$id]=['model'=>$model,'custom_url'=>$url,'key'=>$cipher];
    update_option('crma118_profiles',$profiles,false);
    $cfg=crma_cfg();
    // Keep the active runtime compatible without enabling an inactive legacy profile.
    if($id==='custom'&&crma_active_provider($cfg)===$id&&($old['custom_url']??'')!==$url){$cfg['ai_consent']=false;$cfg['ai_generation_optin']=false;update_option('crma_config',$cfg,false);delete_option('crma_ai_key');return true;}
    if(crma_active_provider($cfg)===$id&&empty($cfg['ai_consent'])===false){ $generation=!empty($cfg['ai_generation_optin']);$ok=crma118_activate($id,true);if($ok&&!$generation){$next=crma_cfg();$next['ai_generation_optin']=false;update_option('crma_config',$next,false);}return $ok; }
    return true;
}
function crma118_mask($key){return $key===''?'Not saved':(strlen($key)>8?'••••••••'.substr($key,-4):'••••••••');}
function crma118_secret($id){
    if($id==='legacy'){ $key=get_option('crma118_unassigned','');if(!$key&&!is_array(get_option('crma118_profiles',null))&&!isset(crma118_external()[crma_cfg()['provider']??'rules']))$key=get_option('crma_ai_key','');return crma_decrypt((string)$key);}
    if(isset(crma118_external()[$id]))return crma_decrypt((string)(crma118_profile($id)['key']??''));
    if($id==='smtp')return crma_smtp_password();
    $options=['rzp'=>'crma_rzp_secret','webhook'=>'crma_webhook_secret','google'=>'crma_google_key','captcha'=>'crma119_captcha_secret'];
    if(!isset($options[$id]))return '';
    return crma_decrypt((string)get_option($options[$id],''));
}
function crma118_reveal_form($id){
    if(!is_ssl()){echo '<p class="crma118-muted">Use HTTPS to reveal a saved secret.</p>';return;}
    echo '<details class="crma118-reveal"><summary>Reveal saved secret</summary><form method="post" action="'.esc_url(admin_url('admin-post.php')).'" target="_blank" rel="noopener noreferrer" autocomplete="off">';
    wp_nonce_field('crma118_reveal');echo '<input type="hidden" name="action" value="crma118_reveal"><input type="hidden" name="credential" value="'.esc_attr($id).'"><label>Confirm your WordPress password <input type="password" name="confirm_password" required autocomplete="current-password"></label>';
    crma_end('Reveal in private tab');echo '</details>';
}
add_action('admin_post_crma118_reveal',function(){
    if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||!current_user_can('manage_options')||!is_ssl()||!crma_ready())wp_die('Forbidden','',['response'=>403]);
    check_admin_referer('crma118_reveal');
    $id=crma_post('credential',40);$pw=$_POST['confirm_password']??null;$user=wp_get_current_user();
    $allowed=crma118_external()+['rzp'=>1,'webhook'=>1,'smtp'=>1,'google'=>1,'captcha'=>1,'legacy'=>1];
    $ok=isset($allowed[$id])&&crma_limit('reveal118:'.$user->ID,5,900)&&is_string($pw)&&strlen($pw)<=4096&&wp_check_password(wp_unslash($pw),$user->user_pass,$user->ID);
    $value=$ok?crma118_secret($id):'';
    crma_audit('credential_reveal',(bool)($ok&&$value!==''),get_current_user_id());
    nocache_headers();header('Cache-Control: no-store, private, max-age=0');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
    if(!$ok||$value==='')wp_die('Credential unavailable or password verification failed.','Credential reveal',['response'=>403]);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Private CRM credential</title><body style="font:16px system-ui;max-width:720px;margin:40px auto;padding:20px"><h1>Saved credential</h1><p>Copy only if needed. Do not share this value or leave this tab open.</p><textarea readonly rows="10" style="width:100%;font:14px monospace">'.esc_textarea($value).'</textarea><p>Close this tab when finished.</p></body></html>';exit;
});
function crma118_fingerprint($id){
    if(isset(crma118_external()[$id]))$data=crma118_profile($id);
    else switch($id){
      case 'rzp':$data=[get_option('crma_rzp_id'),get_option('crma_rzp_secret')];break;
      case 'smtp':$data=[get_option('crma_smtp'),get_option('crma_smtp_secret')];break;
      case 'ga4':case 'gsc':case 'drive':$data=[get_option('crma_google_key'),get_option('crma_google_config')];break;
      default:return '';
    }
    return hash('sha256',serialize($data));
}
function crma118_record($id,$ok,$detail=''){
    $finger=crma118_fingerprint($id);if($finger==='')return;
    update_option('crma118_test_'.$id,['finger'=>$finger,'ok'=>(bool)$ok,'at'=>time(),'detail'=>substr($detail,0,100)],false);
}
function crma118_status($id,$configured){
    if(!$configured)return 'Not configured';
    $r=get_option('crma118_test_'.$id,[]);
    if(!is_array($r)||empty($r['at'])||($r['finger']??'')!==crma118_fingerprint($id))return 'Saved · not tested';
    return (!empty($r['ok'])?($id==='smtp'?'Accepted by mail transport':'Last test passed'):'Last test failed').' · '.gmdate('Y-m-d H:i',(int)$r['at']).' UTC'.(empty($r['ok'])&&!empty($r['detail'])?' · '.$r['detail']:'');
}
function crma118_test_profile($id,&$detail=null){
    $detail='Invalid or missing saved configuration';
    if(!isset(crma118_external()[$id]))return false;
    $p=crma118_profile($id);$key=crma_decrypt((string)($p['key']??''));
    if(!$key||!crma118_model_valid($id,$p['model']??null))return false;
    $result=crma_provider_call(['provider'=>$id,'model'=>$p['model'],'custom_url'=>$p['custom_url']??''],'Return exactly the digit 1.','CRM connection test',$key,$detail);if($result!=='1'&&$detail==='Response received')$detail='Model response did not match test';return $result==='1';
}
function crma118_test_drive(){
    $token=crma_google_token('https://www.googleapis.com/auth/drive.readonly');if(!$token)return false;
    $raw=crma_drive_get('files?pageSize=1&fields=files(id)',$token,20000);
    $data=is_string($raw)?json_decode($raw,true):null;return is_array($data)&&isset($data['files'])&&is_array($data['files']);
}
function crma118_ai_ui($cfg){
    echo '<h2>AI provider manager</h2><p>Save separate credentials for each provider. Test a saved profile before activating it. Tests send a synthetic message only; provider usage limits or charges may apply. Activate a saved provider for conversational replies using approved answers, catalogue entries and reviewed documents only. A connection test alone does not activate it. Use the activation checkbox in the same provider card when saving a key, or select the active provider below. Existing authorized activation is retained.</p>';
    $active=crma_active_provider($cfg);$state=crma122_chat_state($cfg);echo '<p><strong>Selected:</strong> '.esc_html(crma_providers()[$active]??'Forms only').'</p>';
    if($state['mode']==='activation_required'){ $reasons=['missing_key'=>'Save a valid API key.','invalid_model'=>'Save a supported model ID.','invalid_endpoint'=>'Correct the HTTPS endpoint.','owner_authorization'=>'The owner must explicitly authorize conversational AI below.'];echo '<div class="notice notice-warning inline"><p><strong>Conversational AI is inactive:</strong> '.esc_html($reasons[$state['reason']]??'Review provider settings.').' A successful connection test alone does not activate public chat.</p></div>';}else if($state['external_ai'])echo '<p><strong>Conversational AI:</strong> Active for new sessions after visitor privacy acknowledgement.</p>';else echo '<p><strong>Chat mode:</strong> Forms only; no conversational responses.</p>';
    $last=get_option('crma121_runtime',[]);if(is_array($last)&&($last['provider']??'')===$active&&($last['finger']??'')===crma118_fingerprint($active))echo '<p>Last live AI route: '.esc_html(!empty($last['ok'])?'Conversational reply generated':($last['detail']??'Fallback')).' · '.esc_html(gmdate('Y-m-d H:i',(int)$last['at'])).' UTC</p>';
    $attempt=get_option('crma123_last_attempt',[]);if(is_array($attempt)&&($attempt['provider']??'')===$active&&($attempt['finger']??'')===crma118_fingerprint($active))echo '<p><strong>Last model attempt:</strong> '.esc_html($attempt['detail']??'Unknown').' · '.esc_html(gmdate('Y-m-d H:i',(int)$attempt['at'])).' UTC</p>';
    echo '<p><strong>Setup:</strong> Save key → test connection → test conversational reply → authorize provider → open a NEW frontend chat. <a href="'.esc_url(admin_url('options-privacy.php')).'">Review privacy policy</a>. Uploaded documents must be individually approved for AI use.</p>';
    echo '<details class="crma-card crma-expand" '.(get_transient('crma123_preview_'.get_current_user_id())!==false?'open':'').'><summary>Approved context inventory</summary><p>Preview up to fifty approved passages. The selected provider decides relevance during the conversation; no model request is made by this preview.</p>';
    crma_form('ai123_preview');crma_end('Preview approved context');
    $preview=get_transient('crma123_preview_'.get_current_user_id());if(is_array($preview)){delete_transient('crma123_preview_'.get_current_user_id());echo '<p><strong>'.count($preview).' approved passages shown</strong></p>';if(!$preview)echo '<p>No approved knowledge is available. Add or review relevant services, FAQ answers or document content.</p>';else foreach($preview as $source){echo '<details><summary>'.esc_html($source['kind'].' · '.$source['title'].' · '.$source['id']).'</summary><p>'.esc_html(crma121_clip($source['text'],650)).'</p></details>';}}
    echo '</details>';
    crma_form('ai118_activate');echo '<label>Active provider <select name="provider">';
    foreach(crma_providers() as $id=>$label)echo '<option value="'.esc_attr($id).'" '.selected($active,$id,false).'>'.esc_html($label).'</option>';
    echo '</select></label><p><label><input type="checkbox" name="ai_consent"> I authorize the selected provider to process service questions, recent redacted conversation messages, voluntarily shared names and businesses, and approved business knowledge. I have updated the privacy notice.</label></p>';
    crma_end('Activate selected provider');
    echo '<p class="crma118-muted">A configured and authorized generative provider is required for conversational responses. Native and browser modes keep deterministic forms available without generating assistant messages. External conversational AI uses the visitor privacy acknowledgement; private references stay excluded until individually approved.</p><div class="crma118-grid">';
    if(crma118_secret('legacy')!==''){echo '<article class="crma118-card"><h3>Unassigned legacy key</h3><p>Previous settings did not identify its provider. Reveal and assign it manually; it is never used automatically.</p>';crma118_reveal_form('legacy');crma_form('ai118_legacy_remove');echo '<label><input type="checkbox" name="confirm_remove" required> Confirm removal</label>';crma_end('Remove unassigned key');echo '</article>';}
    $defaults=['openai'=>'gpt-4o-mini','anthropic'=>'','gemini'=>'','groq'=>'','openrouter'=>'openrouter/free','custom'=>''];
    foreach(crma118_external() as $id=>$label){
        $p=crma118_profile($id);$key=crma118_secret($id);
        $status=crma_dashboard_test($id,$key!=='');
        $open=($active===$id||($_GET['provider_view']??'')===$id);
        echo '<details class="crma118-card crma-provider" '.($open?'open':'').'><summary><strong>'.esc_html($label).'</strong><span>'.($active===$id&&$state['external_ai']?crma_status_badge('good','Active'):'').crma_status_badge($status[0],$status[1]).'</span></summary><p class="crma118-state">'.esc_html(crma118_status($id,$key!=='')).'</p><p>Key: <code>'.esc_html(crma118_mask($key)).'</code></p>';
        crma_form('ai118_profile');echo '<input type="hidden" name="provider" value="'.esc_attr($id).'">';
        crma_field('model','Model ID',$p['model']??$defaults[$id]);
        if($id==='custom')crma_field('custom_url','HTTPS chat completions URL',$p['custom_url']??'');
        if($id==='openrouter')echo '<p>Only openrouter/free or a :free model is allowed.</p>';
        crma_field('api_key','New API key (blank keeps saved key)','','password');echo '<p><label><input type="checkbox" name="activate_after_save"> Make this the active conversational AI. I authorize this provider to process service questions, recent redacted conversation messages, voluntarily shared names and businesses, and approved business knowledge, and have updated the privacy notice.</label></p>';crma_end('Save / update');
        if($key!==''){
            if($active!==$id||!$state['external_ai']){crma_form('ai118_activate');echo '<input type="hidden" name="provider" value="'.esc_attr($id).'"><p><label><input type="checkbox" name="ai_consent" required> I authorize this provider and have updated the privacy notice.</label></p>';crma_end('Activate this provider');}
            crma118_reveal_form($id);
            crma_form('ai118_test');echo '<input type="hidden" name="provider" value="'.esc_attr($id).'">';crma_end('Test saved connection');
            $ct=get_option('crma121_test_'.$id,[]);if(is_array($ct)&&($ct['finger']??'')===crma118_fingerprint($id))echo '<p>Conversation test: '.esc_html(!empty($ct['ok'])?'Passed':($ct['detail']??'Failed')).'</p>';
            crma_form('ai121_test');echo '<input type="hidden" name="provider" value="'.esc_attr($id).'">';crma_end('Test conversational reply');
            crma_form('ai118_remove');echo '<input type="hidden" name="provider" value="'.esc_attr($id).'"><label><input type="checkbox" name="confirm_remove" required> Confirm removal</label>';crma_end('Remove key');
        }
        echo '</details>';
    }
    echo '</div>';
}
function crma118_other_ui($section){
    $ids=$section==='payment'?['rzp'=>'Razorpay test key secret','webhook'=>'Webhook signing secret']:($section==='smtp'?['smtp'=>'SMTP password']:['google'=>'Google service account JSON']);
    echo '<h3>Saved credentials &amp; connection status</h3>';
    foreach($ids as $id=>$label){$key=crma118_secret($id);echo '<div class="crma118-card"><strong>'.esc_html($label).'</strong><p>'.esc_html($id==='google'?($key!==''?'Encrypted service account saved':'Not configured'):crma118_mask($key)).'</p>';if($key!=='')crma118_reveal_form($id);
    if($id==='rzp'||$id==='smtp')echo '<p>'.esc_html(crma118_status($id,$key!=='')).'</p>';
    if($id==='webhook')echo '<p>Signature secret cannot be verified remotely by a key lookup. Use a signed Razorpay test webhook; no live payment is enabled.</p>';
    echo '</div>';}
    if($section==='google'){foreach(['ga4'=>'GA4','gsc'=>'Search Console','drive'=>'Drive API'] as $id=>$label)echo '<p><strong>'.esc_html($label).':</strong> '.esc_html(crma118_status($id,crma118_secret('google')!=='')).'</p>';crma_form('drive118_test');crma_end('Test saved Drive connection (read-only)');echo '<p>Drive API test does not prove access to a particular file; use the import screen for that.</p>';}
    if($section==='smtp')echo '<p>Send a test email below; acceptance by the mail transport does not guarantee delivery. If CRM SMTP is not configured, WordPress mail is used.</p>';
}
