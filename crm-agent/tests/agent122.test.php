<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);define('CRMA_VERSION','1.2.2');
$options=[];$calls=[];$http=200;$response='';
function add_action(...$args){} function get_option($k,$d=false){global $options;return $options[$k]??$d;}
function update_option($k,$v,$a=null){global $options;$options[$k]=$v;return true;}
function delete_option($k){global $options;unset($options[$k]);}
function crma_cfg(){return get_option('crma_config',[]);}
function crma_encrypt($s){return 'enc:'.$s;}function crma_decrypt($s){return strncmp($s,'enc:',4)===0?substr($s,4):'';}
function crma_normal($s){return strtolower(trim($s));}function wp_json_encode($s){return json_encode($s);}
function get_privacy_policy_url(){return 'https://example.test/privacy';}function home_url($s){return 'https://example.test'.$s;}
function wp_parse_url($s){return parse_url($s);}function wp_http_validate_url($s){return strpos($s,'https://example.test/')===0;}
function wp_safe_remote_post($url,$req){global $calls,$http,$response;$calls[]=[$url,$req];return ['status'=>$http,'body'=>$response];}
function is_wp_error($r){return false;}function wp_remote_retrieve_response_code($r){return $r['status'];}function wp_remote_retrieve_body($r){return $r['body'];}
require __DIR__.'/../integrations.php';require __DIR__.'/../credentials118.php';require __DIR__.'/../knowledge116.php';require __DIR__.'/../agent121.php';require __DIR__.'/../agent122.php';
$n=0;function ck($ok,$label){global $n;if(!$ok)throw new RuntimeException($label);$n++;echo "PASS $label\n";}
$docs=[['id'=>8,'title'=>'Poster designs','text'=>'Event artwork and Instagram campaign creative.']];
$rows=[];$services=[['id'=>5,'title'=>'Poster artwork','description'=>'Social media creative','price'=>120000]];
$reply='{"intent":"answer","reply":"We can discuss artwork for your event. What format would you prefer?","sources":["d8p0"]}';
foreach(['gemini','openai','anthropic','groq','openrouter','custom'] as $p){
    $model=$p==='openrouter'?'openrouter/free':'test-model';$url=$p==='custom'?'https://example.test/chat':'';
    ck(crma118_save_profile($p,$model,$url,'synthetic-'.$p),'save '.$p);
    ck(crma118_activate($p,true),'activate '.$p);
    $cfg=crma_cfg();$state=crma122_chat_state($cfg);
    ck($state['external_ai']&&$state['provider']===$p&&!isset($state['key']),'runtime status '.$p);
    ck(crma122_route($state,true,$p,true,false,true)==='ai','actual route '.$p);
    ck(crma122_route($state,false,$p,true,false,true)==='local_only','visitor opt-out '.$p);
    ck(crma122_route($state,true,$p,false,false,true)==='consent_required','missing session authorization '.$p);
    ck(crma122_route($state,true,'not-selected',true,false,true)==='provider_changed','stale widget provider '.$p);
    ck(crma122_route($state,true,$p,true,false,false)==='rate_limited','quota route '.$p);
    ck(crma122_route($state,true,$p,true,true,true)==='scope_guard','privacy guard '.$p);
    $response=json_encode($p==='gemini'?['candidates'=>[['content'=>['parts'=>[['text'=>$reply]]]]]]:($p==='anthropic'?['content'=>[['text'=>$reply]]]:['choices'=>[['message'=>['content'=>$reply]]]]));
    $detail='';$out=crma121_generate('Good morning, need poster designs',[],[],$cfg,['Need event artwork'],$docs,$detail);
    ck(is_string($out)&&strpos($out,'Event artwork and Instagram campaign creative')!==false,'grounded transport '.$p);
    [$endpoint,$req]=end($calls);ck($req['redirection']===0&&strpos($req['body'],'Instagram campaign creative')!==false,'approved text sent '.$p);
    ck(strpos($req['body'],'Need event artwork')!==false,'same session history '.$p);
    $http=429;ck(crma121_generate('poster designs',[],[],$cfg,[],$docs,$detail)===null&&$detail==='Provider HTTP 429','quota failure '.$p);$http=200;
}
$cfg=crma_cfg();$cfg['ai_generation_optin']=false;
ck(crma122_chat_state($cfg)['mode']==='activation_required','saved key does not imply authorized generation');
ck(strlen(crma122_policy('custom'))<=30,'custom endpoint consent fits database column');
$selected=crma121_sources('unrelated topic',[],[],[],$docs);ck($selected===[],'unrelated documents not transmitted');
ck(count(crma121_sources('what services do you offer',[],[],$services,[]))===1,'general service discovery includes catalogue');
ck(crma121_parse('{"intent":"social","reply":"Good morning! How can I help?","sources":[]}',[],'hey gud morning')!==null,'natural greeting approved');
ck(crma121_parse('{"intent":"social","reply":"Hello, I am CRM Agent.","sources":[]}',[],'whats your name')!==null,'assistant identity approved');
ck(crma121_parse('{"intent":"social","reply":"We offer anything","sources":[]}',[],'give me a quote')===null,'social mode cannot bypass scope');
ck(crma121_parse('{"intent":"answer","reply":"We offer this for ₹1000","sources":["d8p0"]}',crma121_sources('poster designs',[],[],[],$docs))===null,'model invented price refused');
echo "$n checks passed\n";
