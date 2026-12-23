<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);
function wp_json_encode($v,$flags=0){return json_encode($v,$flags);}
function crma_normal($v){return strtolower(trim($v));}
function crma_provider_call($cfg,$prompt,$input,$key,&$detail,$tokens){
    global $queue,$calls;
    $calls[]=['prompt'=>$prompt,'input'=>json_decode($input,true),'provider'=>$cfg['provider']];
    if(!$queue)throw new RuntimeException('Unexpected extra model request');
    $step=array_shift($queue);
    if(is_array($step)&&isset($step['error'])){$detail=$step['error'];return null;}
    $detail='Response received';return is_string($step)?$step:json_encode($step,JSON_UNESCAPED_UNICODE);
}
require __DIR__.'/../knowledge116.php';
require __DIR__.'/../agent121.php';
$n=0;
function check1211($x,$label){global $n;if(!$x)throw new RuntimeException($label);$n++;echo "PASS $label\n";}
function profile1211($language,$script,$english=false,$explicit=false){return ['language'=>$language,'script'=>$script,'explicit'=>$explicit,'target_is_english'=>$english];}
function render1211($language,$reply,$preserved=true){return ['language'=>$language,'reply'=>$reply,'meaning_preserved'=>$preserved];}
$review=['language_matches'=>true,'meaning_preserved'=>true];
$cfg=['provider'=>'gemini'];
$docs=[['id'=>7,'title'=>'Approved poster service','text'=>'We design posters for food brands. Ask for the product, audience and preferred format.']];
$draft=['intent'=>'answer','reply'=>'Please share your product, audience and preferred format.','sources'=>['d7p0']];
$history=[['role'=>'user','text'=>'தமிழில் பதில் சொல்லுங்கள்'],['role'=>'assistant','text'=>'வணக்கம்! முந்தைய பதில்.']];
$turns=[
 ['வணக்கம். போஸ்டர் வடிவமைப்பு வேண்டும்.','Tamil','Tamil','உங்கள் தயாரிப்பு, பார்வையாளர்கள் மற்றும் விருப்பமான வடிவத்தைப் பகிருங்கள்.',false,false],
 ['Can you tell me what information you need for an Instagram poster?','English','Latin',$draft['reply'],true,false],
 ['En food brand ku Instagram poster design venum, enna details kudukkanum?','Romanized Tamil','Latin','Unga product, audience, preferred format details share pannunga.',false,false],
 ['Mujhe apne food brand ke liye Instagram poster chahiye, kya details deni hongi?','Romanized Hindi','Latin','Apne product, audience aur preferred format ki details bata dijiye.',false,false],
 ['Nanna food brand ge poster design beku.','Romanized Kannada','Latin','Nimma product, audience, preferred format details kodi.',false,false],
 ['Enikku poster design venam.','Romanized Malayalam','Latin','Ningalude product, audience, preferred format details share cheyyu.',false,false],
 ['నాకు పోస్టర్ డిజైన్ కావాలి.','Telugu','Telugu','మీ ఉత్పత్తి, ప్రేక్షకులు మరియు ఇష్టమైన ఆకృతిని తెలియజేయండి.',false,false],
 ['Responde en español.','Spanish','Latin','Comparte tu producto, público y formato preferido.',false,true],
 ['Please reply in Tamil.','Tamil','Tamil','உங்கள் தயாரிப்பு மற்றும் விருப்பமான வடிவத்தைப் பகிருங்கள்.',false,true],
 ['What do you need from me now?','English','Latin',$draft['reply'],true,false]
];
foreach($turns as [$message,$lang,$script,$reply,$english,$explicit]){
    $queue=[profile1211($lang,$script,$english,$explicit),$draft,render1211($lang,$reply),$review];$calls=[];$budget=0;
    $out=crma1211_generate($message,[],[],$cfg,$history,$docs,$detail,function()use(&$budget){$budget++;return true;},$prices,$identity,$action,false);
    check1211($out===$reply&&$budget===3&&count($calls)===4&&$queue===[],$lang.' current-turn switching');
    check1211(array_keys($calls[0]['input'])===['message']&&$calls[0]['input']['message']===$message,$lang.' profile has no past assistant');
    $input=$calls[1]['input'];check1211(end($input)===$message&&$input['history']===$history&&isset($input['approved_sources'])&&strpos($calls[1]['prompt'],'neutral English semantic draft')!==false,$lang.' latest turn is last in grounded draft');
    check1211(array_keys($calls[2]['input'])===['language_profile','semantic_draft','message']&&$calls[2]['input']['message']===$message&&$calls[2]['input']['semantic_draft']===$draft['reply'],$lang.' final rendering is independent of transcript');
    check1211(array_keys($calls[3]['input'])===['language_profile','semantic_draft','candidate_reply','message']&&$calls[3]['input']['candidate_reply']===$reply,$lang.' independent review sees current turn and draft only');
    $history[]=['role'=>'user','text'=>$message];$history[]=['role'=>'assistant','text'=>$reply];
}
$queue=[profile1211('Romanized Tamil','Latin'),$draft,render1211('Romanized Tamil','Unga விவரங்கள் share pannunga.'),render1211('Romanized Tamil','Unga details share pannunga.'),$review];$calls=[];$budget=0;
$out=crma1211_generate('Enna details venum?',[],[],$cfg,$history,$docs,$detail,function()use(&$budget){$budget++;return true;},$prices,$identity,$action);
check1211($out==='Unga details share pannunga.'&&count($calls)===5&&$budget===4,'native script contamination repaired within request ceiling');
$queue=[profile1211('Romanized Hindi','Latin'),$draft,render1211('Romanized Tamil','Unga details share pannunga.'),render1211('Romanized Hindi','Details bata dijiye.'),$review];$calls=[];
check1211(crma1211_generate('Kya details deni hongi?',[],[],$cfg,$history,$docs,$detail,function(){return true;})==='Details bata dijiye.'&&count($calls)===5,'wrong romanized language tag repaired');
$queue=[profile1211('Romanized Hindi','Latin'),$draft,render1211('Romanized Hindi',$draft['reply']),render1211('Romanized Hindi',$draft['reply'])];$calls=[];
check1211(crma1211_generate('Kya details deni hongi?',[],[],$cfg,$history,$docs,$detail,function(){return true;},$prices,$identity,$action)===null&&count($calls)===4&&$prices===[]&&$action===null,'untranslated English draft never leaked');
$queue=[profile1211('English','Latin',true),$draft,render1211('English','It costs ₹500.'),render1211('English','It costs ₹500.')];$calls=[];
check1211(crma1211_generate('What details?',[],[],$cfg,$history,$docs,$detail,function(){return true;})===null&&count($calls)===4,'localized invented prices rejected');
$recover=['intent'=>'clarify','reply'=>'Please verify your email to securely retrieve your own records.','sources'=>[],'next_action'=>'recover'];
$queue=[profile1211('English','Latin',true),$recover,render1211('English',$recover['reply'])+['next_action'=>'checkout','sources'=>['private']],$review];$calls=[];
$out=crma1211_generate('I want to view my existing quotations and projects.',[],[],$cfg,$history,$docs,$detail,function(){return true;},$prices,$identity,$action,false);
check1211($out===$recover['reply']&&$action==='recover'&&$prices===[]&&!isset($calls[2]['input']['customer_verified'])&&$calls[1]['input']['customer_verified']===false,'renderer cannot replace verified recovery action or citations');
// Same Latin script and claimed label, but the independent AI review catches the actual wrong language.
$queue=[profile1211('Romanized Hindi','Latin'),$draft,render1211('Romanized Hindi','Unga details share pannunga.'),['language_matches'=>false,'meaning_preserved'=>true],render1211('Romanized Hindi','Details bata dijiye.'),$review];$calls=[];
check1211(crma1211_generate('Kya details deni hongi?',[],[],$cfg,$history,$docs,$detail,function(){return true;})==='Details bata dijiye.'&&count($calls)===6,'independent review catches mislabeled same-script language');
$queue=[profile1211('Romanized Hindi','Latin'),$draft,render1211('Romanized Hindi','Unga details share pannunga.'),['language_matches'=>false,'meaning_preserved'=>true],render1211('Romanized Hindi','Unga details share pannunga.'),['language_matches'=>false,'meaning_preserved'=>true]];$calls=[];
check1211(crma1211_generate('Kya details deni hongi?',[],[],$cfg,$history,$docs,$detail,function(){return true;},$prices,$identity,$action)===null&&count($calls)===6&&$action===null,'review rejects repeat mismatch and stops');
$queue=[profile1211('English','Latin',true),$draft,['error'=>'Provider HTTP 429']];$calls=[];
check1211(crma1211_generate('What details?',[],[],$cfg,$history,$docs,$detail,function(){return true;})===null&&count($calls)===3&&$detail==='Provider HTTP 429','no retry on provider quota failure');
$queue=[profile1211('English','Latin',true)];$calls=[];
check1211(crma1211_generate('What details?',[],[],$cfg,$history,$docs,$detail,function(){return false;})===null&&count($calls)===1,'revoked consent or quota blocks all subsequent calls');
$queue=[profile1211('Tamil','Tamil')];$calls=[];
check1211(crma1211_generate('What details?',[],[],$cfg,$history,$docs,$detail,function(){return true;})===null&&count($calls)===1,'invalid native-script classification for Latin visitor without explicit request');
$queue=[profile1211('English','Latin',true),$draft];$calls=[];$budget=0;
check1211(crma1211_generate('What details?',[],[],$cfg,$history,$docs,$detail,function()use(&$budget){return ++$budget===1;},$prices,$identity,$action)===null&&count($calls)===2&&$prices===[]&&$identity===[]&&$action===null,'missing localization authorization never returns draft');
$medium=[['id'=>99,'title'=>'Large context','text'=>str_repeat('source paragraph ',7000)]];
$big_draft=['intent'=>'answer','reply'=>'The source describes a paragraph.','sources'=>['d99p4']];
$queue=[profile1211('English','Latin',true),['ids'=>['d99p4']],$big_draft,render1211('English',$big_draft['reply']),$review];$calls=[];
check1211(crma1211_generate('Please explain the source',[],[],$cfg,[],$medium,$detail,function(){return true;})===$big_draft['reply']&&count($calls)===5,'large corpus selects evidence and still reserves localization');
$queue=[profile1211('English','Latin',true),['ids'=>['d99p4']],$big_draft,render1211('Tamil','வணக்கம்'),render1211('Tamil','வணக்கம்')];$calls=[];
check1211(crma1211_generate('Please explain the source',[],[],$cfg,[],$medium,$detail,function(){return true;})===null&&count($calls)===5,'large corpus bounded after two invalid renderings');
$queue=[profile1211('Tamil','Tamil'),['intent'=>'social','reply'=>'How can I help?','sources'=>[]],render1211('Tamil','எப்படி உதவலாம்?'),$review];$calls=[];
check1211(crma1211_generate('👍',[],[],$cfg,[['role'=>'user','text'=>'தமிழ்'],['role'=>'assistant','text'=>'Old assistant']],[],$detail,function(){return true;})==='எப்படி உதவலாம்?'&&$calls[0]['input']===['message'=>'👍','prior_visitor_text'=>'தமிழ்'],'letterless turn can use prior visitor but never assistant');
check1211(!crma1211_script_matches('Tamil தமிழ்','Latin')&&crma1211_script_matches('Unga details share pannunga','Latin'),'generic Unicode script checks');
echo "$n checks passed\n";
