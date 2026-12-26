<?php
if(!defined('ABSPATH'))exit;
// Resolve actual runtime state on the server, not from cached theme markup.
function crma122_chat_state($cfg){
    $id=crma_active_provider($cfg);$external=isset(crma118_external()[$id]);
    $profile=$external?crma118_profile($id):[];
    $reason='';
    if($external){
        if(crma118_secret($id)==='')$reason='missing_key';
        elseif(!crma118_model_valid($id,$profile['model']??null))$reason='invalid_model';
        elseif($id==='custom'&&!crma_custom_url($profile['custom_url']??''))$reason='invalid_endpoint';
        elseif(empty($cfg['ai_consent'])||empty($cfg['ai_generation_optin']))$reason='owner_authorization';
    }
    $ready=$external&&$reason==='';
    return ['provider'=>$id,'label'=>crma_providers()[$id]??'Forms only','external_ai'=>$ready,'mode'=>$ready?'ai':($external?'activation_required':($id==='browser'?'browser':'native')),'reason'=>$reason,'policy'=>$ready?crma122_policy($id):'storage-v1','version'=>CRMA_VERSION,'privacy_url'=>get_privacy_policy_url()?:home_url('/'),'captcha_sitekey'=>function_exists('crma119_captcha_sitekey')?crma119_captcha_sitekey():'','otp_enabled'=>function_exists('crma14_captcha_ready')&&crma14_captcha_ready()];
}
function crma122_policy($id){
    // Restrict custom consent to the destination that was disclosed. Fits varchar(30).
    return $id==='custom'?'ai3-custom-'.substr(hash('sha256',(string)(crma118_profile($id)['custom_url']??'')),0,19):'storage-ai-'.$id .'-v3';
}
function crma122_route($state,$requested,$requestedProvider,$consented,$allowed){
    if($state['mode']==='activation_required')return 'activation_required';
    if(!$state['external_ai'])return $state['mode'];
    if($requested!==true)return 'local_only';
    if($requestedProvider!==$state['provider'])return 'provider_changed';
    if(!$consented)return 'consent_required';
    if(!$allowed)return 'rate_limited';
    return 'ai';
}
function crma122_route_label($route){
    return ['activation_required'=>'Provider needs owner activation or valid credentials','local_only'=>'Visitor selected local-only chat','provider_changed'=>'Provider changed; new consent required','consent_required'=>'Session lacks current provider consent','rate_limited'=>'Hourly AI limit reached','provider_error'=>'Provider failed or returned an invalid reply','browser'=>'Forms only','native'=>'Forms only','ai'=>'Conversational reply generated'][$route]??'Forms only';
}
function crma122_status($provider,$route,$detail=''){
    if(!isset(crma118_external()[$provider]))return;
    crma121_runtime_status($provider,$route==='ai',$detail?:crma122_route_label($route));
    if(in_array($route,['ai','provider_error','rate_limited'],true))update_option('crma123_last_attempt',['provider'=>$provider,'finger'=>crma118_fingerprint($provider),'route'=>$route,'detail'=>substr($detail?:crma122_route_label($route),0,100),'at'=>time()],false);
}

function crma122_revoke_document($id){
    $a=get_option('crma121_approved_docs',[]);
    if(is_array($a)&&isset($a[$id])){unset($a[$id]);update_option('crma121_approved_docs',$a,false);}
}
function crma122_revoke_drive_versions($source_id,$new_id){
    global $wpdb;
    $a=get_option('crma121_approved_docs',[]);if(!is_array($a))return;
    foreach($a as $id=>$revision){
        if((int)$id===(int)$new_id)continue;
        $body=$wpdb->get_var($wpdb->prepare('SELECT body FROM '.crma_table('documents').' WHERE id=%d',(int)$id));
        if(!$body){unset($a[$id]);continue;}
        $d=crma_doc_decode(crma_decrypt($body));
        if(($d['source']??'')==='google_drive'&&($d['source_id']??'')===$source_id)unset($a[$id]);
    }
    update_option('crma121_approved_docs',$a,false);
}
