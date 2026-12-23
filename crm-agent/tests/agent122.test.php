<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);define('CRMA_VERSION','1.2.11');
$options=[];$calls=[];$http=200;$response='';$site_title='Sample Studio';
function get_bloginfo($key,$filter='raw'){global $site_title;return $key==='name'?$site_title:'';}
function add_action(...$args){} function get_option($k,$d=false){global $options;return $options[$k]??$d;}
function update_option($k,$v,$a=null){global $options;$options[$k]=$v;return true;}
function delete_option($k){global $options;unset($options[$k]);}
function crma_cfg(){return get_option('crma_config',[]);}
function crma_encrypt($s){return 'enc:'.$s;}function crma_decrypt($s){return strncmp($s,'enc:',4)===0?substr($s,4):'';}
function crma_normal($s){return strtolower(trim($s));}function wp_json_encode($s){return json_encode($s);}
function get_privacy_policy_url(){return 'https://example.test/privacy';}function home_url($s){return 'https://example.test'.$s;}
function wp_parse_url($s){return parse_url($s);}function wp_http_validate_url($s){return strpos($s,'https://example.test/')===0;}
function wp_safe_remote_post($url,$req){global $calls,$http,$response,$status_queue,$response_queue;$calls[]=[$url,$req];return ['status'=>!empty($status_queue)?array_shift($status_queue):$http,'body'=>!empty($response_queue)?array_shift($response_queue):$response];}
function is_wp_error($r){return false;}function wp_remote_retrieve_response_code($r){return $r['status'];}function wp_remote_retrieve_body($r){return $r['body'];}
require __DIR__.'/../integrations.php';require __DIR__.'/../credentials118.php';require __DIR__.'/../knowledge116.php';require __DIR__.'/../agent121.php';require __DIR__.'/../agent122.php';
$n=0;function ck($ok,$label){global $n;if(!$ok)throw new RuntimeException($label);$n++;echo "PASS $label\n";}
$docs=[['id'=>8,'title'=>'Poster designs','text'=>'Event artwork and Instagram campaign creative.']];
$rows=[];$services=[['id'=>5,'title'=>'Poster artwork','description'=>'Social media creative','price'=>120000]];
$reply='{"intent":"answer","reply":"We create Instagram campaign artwork for events. What format would you prefer?","sources":["d8p0"]}';
foreach(['gemini','openai','anthropic','groq','openrouter','custom'] as $p){
    $model=$p==='openrouter'?'openrouter/free':'test-model';$url=$p==='custom'?'https://example.test/chat':'';
    ck(crma118_save_profile($p,$model,$url,'synthetic-'.$p),'save '.$p);
    ck(crma118_activate($p,true),'activate '.$p);
    $cfg=crma_cfg();$state=crma122_chat_state($cfg);
    ck($state['external_ai']&&$state['provider']===$p&&!isset($state['key']),'runtime status '.$p);
    ck(crma122_route($state,true,$p,true,true)==='ai','actual route '.$p);
    ck(crma122_route($state,false,$p,true,true)==='local_only','visitor opt-out '.$p);
    ck(crma122_route($state,true,$p,false,true)==='consent_required','missing session authorization '.$p);
    ck(crma122_route($state,true,'not-selected',true,true)==='provider_changed','stale widget provider '.$p);
    ck(crma122_route($state,true,$p,true,false)==='rate_limited','quota route '.$p);
    $response=json_encode($p==='gemini'?['candidates'=>[['content'=>['parts'=>[['text'=>$reply]]]]]]:($p==='anthropic'?['content'=>[['text'=>$reply]]]:['choices'=>[['message'=>['content'=>$reply]]]]));
    $detail='';$out=crma121_generate('Good morning, need poster designs',[],[],$cfg,['Need event artwork'],$docs,$detail);
    ck($out===json_decode($reply,true)['reply'],'grounded transport '.$p);
    [$endpoint,$req]=end($calls);ck($req['redirection']===0&&strpos($req['body'],'Instagram campaign creative')!==false,'approved text sent '.$p);
    ck(strpos($req['body'],'Need event artwork')!==false,'same session history '.$p);
    $social='{"intent":"social","reply":"Hey! How can I help your business?","sources":[]}';
    $response=json_encode($p==='gemini'?['candidates'=>[['content'=>['parts'=>[['text'=>$social]]]]]]:($p==='anthropic'?['content'=>[['text'=>$social]]]:['choices'=>[['message'=>['content'=>$social]]]]));
    foreach(['heyy','hii'] as $hello){
        $out=crma121_generate($hello,[],[],$cfg,[],$docs,$detail);
        ck($out===json_decode($social,true)['reply']&&$detail==='Response received','mock greeting transport '.$p.' '.$hello);
    }
    $response=json_encode($p==='gemini'?['candidates'=>[['content'=>['parts'=>[['text'=>$reply]]]]]]:($p==='anthropic'?['content'=>[['text'=>$reply]]]:['choices'=>[['message'=>['content'=>$reply]]]]));
    $status_queue=[503,200];$before=count($calls);$budget=0;
    $out=crma121_generate('poster designs',[],[],$cfg,[],$docs,$detail,function()use(&$budget){$budget++;return true;});
    ck($out===json_decode($reply,true)['reply']&&$detail==='Response received'&&count($calls)===$before+2&&$budget===1,'503 retry returns genuine response '.$p);
    [$firstUrl,$firstReq]=$calls[$before];[$secondUrl,$secondReq]=$calls[$before+1];
    ck($firstUrl===$secondUrl&&$firstReq['body']===$secondReq['body'],'retry same provider and context '.$p);
    $status_queue=[503,503];$before=count($calls);
    ck(crma121_generate('poster designs',[],[],$cfg,[],$docs,$detail,function(){return true;})===null&&$detail==='Provider HTTP 503'&&count($calls)===$before+2,'repeated 503 bounded '.$p);
    $status_queue=[503];$before=count($calls);
    ck(crma121_generate('poster designs',[],[],$cfg,[],$docs,$detail,function(){return false;})===null&&count($calls)===$before+1,'503 retry denied by budget or consent '.$p);
    $http=401;$before=count($calls);
    ck(crma121_generate('poster designs',[],[],$cfg,[],$docs,$detail,function(){return true;})===null&&count($calls)===$before+1,'no auth retry '.$p);$http=200;
    $http=429;$before=count($calls);ck(crma121_generate('poster designs',[],[],$cfg,[],$docs,$detail,function(){return true;})===null&&$detail==='Provider HTTP 429'&&count($calls)===$before+1,'quota failure '.$p);$http=200;
}
// New end-to-end provider transport test: no real credentials or network.
foreach(['gemini','openai','anthropic','groq','openrouter','custom'] as $p){
    $model=$p==='openrouter'?'openrouter/free':'test-model';$url=$p==='custom'?'https://example.test/chat':'';
    ck(crma118_save_profile($p,$model,$url,'synthetic-'.$p)&&crma118_activate($p,true),'isolated pipeline authorization '.$p);
    $wrap=function($data)use($p){$r=json_encode($data,JSON_UNESCAPED_UNICODE);return json_encode($p==='gemini'?['candidates'=>[['content'=>['parts'=>[['text'=>$r]]]]]]:($p==='anthropic'?['content'=>[['text'=>$r]]]:['choices'=>[['message'=>['content'=>$r]]]]));};
    $response_queue=[
        $wrap(['language'=>'Romanized Hindi','script'=>'Latin','explicit'=>false,'target_is_english'=>false]),
        $wrap(['intent'=>'answer','reply'=>'We create Instagram campaign artwork. What format would you prefer?','sources'=>['d8p0']]),
        $wrap(['language'=>'Romanized Hindi','reply'=>'Hum Instagram campaign artwork banate hain. Aapko kaunsa format chahiye?','meaning_preserved'=>true]),
        $wrap(['language_matches'=>true,'meaning_preserved'=>true])
    ];
    $before=count($calls);$budget=0;
    $localized=crma1211_generate('Mujhe Instagram poster chahiye.',[],[],crma_cfg(),[['role'=>'user','text'=>'தமிழில் பதில் சொல்லுங்கள்'],['role'=>'assistant','text'=>'முந்தைய பதில்']],$docs,$detail,function()use(&$budget){$budget++;return true;},$prices,$identity,$action);
    ck($localized==='Hum Instagram campaign artwork banate hain. Aapko kaunsa format chahiye?'&&count($calls)===$before+4&&$budget===3,'isolated Hinglish provider transport '.$p);
    ck(strpos($calls[$before][1]['body'],'approved_sources')===false&&strpos($calls[$before+2][1]['body'],'approved_sources')===false&&strpos($calls[$before+1][1]['body'],'Instagram campaign creative')!==false,'only semantic stage receives knowledge '.$p);
    ck($calls[$before][0]===$calls[$before+1][0]&&$calls[$before][0]===$calls[$before+2][0]&&$calls[$before][0]===$calls[$before+3][0],'all stages use selected endpoint '.$p);
}
$cfg=crma_cfg();$cfg['ai_generation_optin']=false;
ck(crma122_chat_state($cfg)['mode']==='activation_required','saved key does not imply authorized generation');
ck(strlen(crma122_policy('custom'))<=30,'custom endpoint consent fits database column');
ck(count(crma121_sources('what services do you offer',[],[],$services,[]))===1,'general service discovery includes catalogue');
ck(crma121_parse('{"intent":"social","reply":"Good morning! How can I help?","sources":[]}',[],'hey gud morning')!==null,'natural greeting approved');
ck(crma121_parse('{"intent":"social","reply":"Hello, I am CRM Agent.","sources":[]}',[],'whats your name')!==null,'assistant identity approved');
ck(crma121_parse('{"intent":"answer","reply":"We offer this for ₹1000","sources":["d8p0"]}',crma121_sources('poster designs',[],[],[],$docs))===null,'model invented price refused');
ck(crma122_chat_state($cfg)['reason']==='owner_authorization','distinguishes owner authorization from missing credentials');
ck(crma121_parse('{"intent":"social","reply":"Hello! I am here. How can I help?","sources":[]}',[],'hey u there')!==null,'informal greeting accepted from provider');
ck(crma121_parse('{"intent":"clarify","reply":"We offer all services for ₹500, interested?","sources":[]}',[],'poster')===null,'invented price rejected');
ck(crma121_sources('poster designing',[],[],[],$docs)[0]['id']==='d8p0','designing matches design');
ck(crma121_sources('yes',['poster designs'],[],[],$docs)[0]['id']==='d8p0','short follow-up retains relevant context');
ck(crma118_save_profile('gemini','models/gemini-test','','synthetic-gemini'),'canonical Gemini model accepted');
ck(crma118_profile('gemini')['model']==='gemini-test','Google resource prefix normalized');
$response=json_encode(['candidates'=>[['finishReason'=>'MAX_TOKENS','content'=>['parts'=>[['text'=>'partial']]]]]]);
ck(crma_provider_call(['provider'=>'gemini'],'synthetic','test',null,$detail,2048)===null&&$detail==='Provider output truncated','truncated response distinguished');
$response=json_encode(['promptFeedback'=>['blockReason'=>'SAFETY']]);
ck(crma_provider_call(['provider'=>'gemini'],'synthetic','test',null,$detail,2048)===null&&$detail==='Provider declined content','provider safety decline distinguished');
ck(!crma123_number_safe('Would 5000 be okay?','clarify'),'ambiguous numeric amount refused');
// Simulate independent option stores. This does not replace a two-site WordPress staging test.
$siteA=$options;$site_title='Northwind Studio';
ck(crma124_site_title()==='Northwind Studio','site A title');
ck(crma118_secret('gemini')==='synthetic-gemini','site A key retained');
$options=[];$site_title='Harbor &amp; Co';
ck(crma124_site_title()==='Harbor & Co','site B title decoded');
ck(crma118_secret('gemini')==='','site B has no inherited key');
ck(!crma122_chat_state(crma_cfg())['external_ai'],'fresh site cannot silently activate external AI');
ck(crma118_save_profile('gemini','test-model','','separate-site-key'),'site B independent provider profile');
ck(crma118_activate('gemini',true),'site B owner authorizes provider');
ck(crma118_secret('gemini')==='separate-site-key','site B separate key');
$response=json_encode(['candidates'=>[['content'=>['parts'=>[['text'=>$reply]]]]]]);
$detail='';$out=crma121_generate('poster design',[],[],crma_cfg(),[],$docs,$detail);
ck(is_string($out),'site B conversational response');
[$endpoint,$req]=end($calls);
ck($req['headers']['x-goog-api-key']==='separate-site-key','site B uses only its own key');
ck(strpos($req['body'],'Harbor & Co')!==false&&strpos($req['body'],'Northwind Studio')===false,'site B sends only current title');
$options=$siteA;$site_title='Northwind Studio';
ck(crma118_secret('gemini')==='synthetic-gemini','site A remains independent');
$site_title='<b></b>';ck(crma124_site_title()==='This website','blank title fallback');
// Shared punctuation must never be treated as evidence of a particular script.
// Multilingual transport regression: synthetic responses, no real API credentials.
$localized=[
  ['ta','வணக்கம்','எனக்கு போஸ்டர் வடிவமைப்பு வேண்டும்','போஸ்டர் வடிவமைப்புக்கு எந்த வடிவம் வேண்டும்?','அதன் விலை என்ன?'],
  ['hi','नमस्ते','मुझे पोस्टर डिजाइन चाहिए','पोस्टर के लिए कौन सा प्रारूप चाहिए?','इसकी कीमत क्या है?'],
  ['kn','ನಮಸ್ಕಾರ','ನನಗೆ ಪೋಸ್ಟರ್ ವಿನ್ಯಾಸ ಬೇಕು','ಪೋಸ್ಟರ್‌ಗೆ ಯಾವ ವಿನ್ಯಾಸ ಬೇಕು?','ಅದರ ಬೆಲೆ ಎಷ್ಟು?'],
  ['te','నమస్కారం','నాకు పోస్టర్ డిజైన్ కావాలి','పోస్టర్‌కు ఏ రూపం కావాలి?','దాని ధర ఎంత?'],
  ['ml','നമസ്കാരം','എനിക്ക് പോസ്റ്റർ ഡിസൈൻ വേണം','പോസ്റ്ററിന് ഏത് രൂപം വേണം?','അതിന്റെ വില എത്ര?'],
];
foreach($localized as [$lang,$greeting,$question,$translated,$follow]){
  ck(crma121_sources($question,[],[],[],$docs)[0]['id']==='d8p0','cross-language English document retrieval '.$lang);
  ck(crma121_sources($follow,[$question],[],[],$docs)[0]['id']==='d8p0','multilingual price follow-up retains source '.$lang);
  ck(crma121_parse(json_encode(['intent'=>'decline','reply'=>$translated,'sources'=>[]]),[],$question)===$translated,'provider-generated localized decline preserved '.$lang);
  foreach(['gemini','openai','anthropic','groq','openrouter','custom'] as $provider){
    $model=$provider==='openrouter'?'openrouter/free':'test-model';$url=$provider==='custom'?'https://example.test/chat':'';
    ck(crma118_save_profile($provider,$model,$url,'synthetic-'.$provider)&&crma118_activate($provider,true),'multilingual profile '.$provider.' '.$lang);
    $r=json_encode(['intent'=>'answer','reply'=>$translated,'sources'=>['d8p0']]);
    $response=json_encode($provider==='gemini'?['candidates'=>[['content'=>['parts'=>[['text'=>$r]]]]]]:($provider==='anthropic'?['content'=>[['text'=>$r]]]:['choices'=>[['message'=>['content'=>$r]]]]));
    $out=crma121_generate($question,[],[],crma_cfg(),[],$docs,$detail);
    ck($out===$translated&&$detail==='Response received','multilingual genuine provider parsing (mock) '.$provider.' '.$lang);
    ck(strpos(end($calls)[1]['body'],'Instagram campaign creative')!==false,'cross-language source sent '.$provider.' '.$lang);
  }
}
ck(!crma123_number_safe('कीमत ५०००','answer'),'Devanagari digits cannot bypass price safeguard');
ck(!crma123_number_safe('ಬೆಲೆ ೫೦೦','clarify'),'Kannada digits cannot bypass price safeguard');
ck(crma128_identity(['name'=>'மீரா'],'என் பெயர் மீரா.')['name']==='மீரா','literal multilingual model identity');
ck(crma128_identity(['name'=>'Invented'],'என் பெயர் மீரா.')['name']==='','invented identity refused');
echo "$n checks passed\n";
