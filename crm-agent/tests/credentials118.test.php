<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);
$options=['crma_config'=>['provider'=>'gemini','model'=>'gemini-test','v116_provider_optin'=>true,'ai_consent'=>true],'crma_ai_key'=>'enc:old-gemini-key'];
$calls=[];$http=200;$response='{"choices":[{"message":{"content":"1"}}]}';
function get_option($k,$default=false){global $options;return $options[$k]??$default;}
function update_option($k,$v,$autoload=null){global $options;$options[$k]=$v;return true;}
function delete_option($k){global $options;unset($options[$k]);return true;}
function crma_cfg(){return get_option('crma_config',[]);}
function crma_active_provider($cfg){return !empty($cfg['v116_provider_optin'])?$cfg['provider']:'rules';}
function crma_encrypt($v){return 'enc:'.$v;}
function crma_decrypt($v){return substr($v,0,4)==='enc:'?substr($v,4):'';}
function add_action($a,$b){}
function wp_parse_url($s){return parse_url($s);}
function wp_http_validate_url($v){return strpos($v,'https://example.test/')===0||strpos($v,'https://other.test/')===0;}
function wp_json_encode($v){return json_encode($v);}
function wp_safe_remote_post($u,$a){global $calls,$http,$response;$calls[]=[$u,$a];return ['status'=>$http,'body'=>$response];}
function is_wp_error($r){return false;}
function wp_remote_retrieve_response_code($r){return $r['status'];}
function wp_remote_retrieve_body($r){return $r['body'];}
require __DIR__.'/../integrations.php';
require __DIR__.'/../credentials118.php';
$n=0;function ck($b,$label){global $n;if(!$b)throw new RuntimeException($label);echo 'PASS '.$label.PHP_EOL;$n++;}
ck(crma118_secret('gemini')==='old-gemini-key','legacy key maps to original provider');
ck(crma118_secret('openai')==='','legacy key never crosses providers');
ck(crma118_save_profile('openai','gpt-test','','openai-fake-key'),'save secondary profile');
ck(crma118_secret('gemini')==='old-gemini-key','legacy profile preserved');
ck(crma118_secret('openai')==='openai-fake-key','separate key saved');
ck(crma_cfg()['provider']==='gemini','saving inactive profile does not activate');
ck(!crma118_activate('openai',false),'external opt-in required');
ck(crma118_activate('openai',true),'activate saved profile');
ck(crma_cfg()['provider']==='openai','active profile changes');
ck(crma118_save_profile('openai','gpt-new','',''),'blank key preserves key');
ck(crma118_secret('openai')==='openai-fake-key','key retained');
ck(crma118_test_profile('openai',$detail),'saved key test');
ck($calls[count($calls)-1][1]['headers']['Authorization']==='Bearer openai-fake-key','test uses only selected key');
ck(crma118_test_profile('gemini',$detail)===false,'wrong response type fails');
ck($calls[count($calls)-1][1]['headers']['x-goog-api-key']==='old-gemini-key','inactive test uses own Gemini key');
ck(crma_cfg()['provider']==='openai','test never activates');
crma118_record('openai',true);
ck(strpos(crma118_status('openai',true),'Last test passed')===0,'test result saved');
ck(crma118_save_profile('openai','gpt-new','','new-key'),'rotate key');
ck(crma118_status('openai',true)==='Saved · not tested','rotation invalidates old result');
$http=429;ck(!crma118_test_profile('openai',$detail)&&$detail==='Provider HTTP 429','quota failure diagnostic');
ck(!crma118_save_profile('openrouter','paid/model','','key'),'reject paid OpenRouter model');
ck(crma118_save_profile('openrouter','openrouter/free','','key'),'allow free model');
ck(crma118_save_profile('custom','model','https://example.test/chat','custom-key'),'custom profile saved');
ck(!crma118_save_profile('custom','model','https://other.test/chat',''),'custom URL change cannot reuse old key silently');
ck(!crma118_save_profile('custom','model','http://example.test/chat','key'),'insecure URL rejected');
ck(!crma118_save_profile('groq','model','','bad key'),'whitespace rejected');
ck(crma118_save_profile('openai','','','',true),'remove active key');
ck(crma_active_provider(crma_cfg())==='rules','remove active key falls back');
ck(crma118_secret('gemini')==='old-gemini-key','remove does not affect other keys');
ck(crma118_secret('openai')==='','removed key not resurrected');
ck(crma118_mask('short')==='••••••••','short keys not exposed');
ck(strpos(crma118_mask('abcdefgh1234'),'abcdefgh')===false,'masked key suffix only');
ck(!crma118_activate('unknown',true),'unknown provider rejected');
echo "$n checks passed\n";
