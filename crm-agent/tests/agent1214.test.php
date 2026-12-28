<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);
function add_action(...$args){} function add_filter(...$args){}
function get_option($k,$d=false){return $d;}
function crma118_secret($id){return 'synthetic-key';}
function wp_safe_remote_post($url,$args){global $http14,$req14;$req14=['url'=>$url,'body'=>json_decode($args['body'],true),'timeout'=>$args['timeout'],'redirection'=>$args['redirection']];return $http14;}
function is_wp_error($r){return false;}
function wp_remote_retrieve_response_code($r){return $r['code'];}
function wp_remote_retrieve_body($r){return json_encode($r['body']);}

function crma1213_public_url($link){return $link['id'];}
function crma1213_public_get($url,$cap){return ['body'=>$url];}
function crma1213_public_folder_links($html,$parent){
    $folder=['id'=>'child','key'=>'','folder'=>true,'kind'=>'folder','name'=>'Nested'];
    $file=['id'=>'file','key'=>'','folder'=>false,'kind'=>'','name'=>'Offers.txt'];
    $meta=['id'=>'meta','key'=>'','folder'=>false,'kind'=>'','name'=>'._Offers.txt'];
    return $parent==='root'?[$folder,$meta]:[$file,$folder];
}
function crma1213_public_import($link,$cat){return $link['id']==='file';}
function wp_json_encode($v,$flags=0){return json_encode($v,$flags);}
function sanitize_textarea_field($s){return trim($s);}
function crma_provider_call($cfg,$prompt,$input,$key,&$detail,$tokens,&$usage=null){
    global $queue,$calls;$calls[]=['input'=>json_decode($input,true),'provider'=>$cfg['provider'],'timeout'=>$cfg['request_timeout']??0];
    if(!$queue)throw new RuntimeException('Unexpected model request');
    $v=array_shift($queue);if(isset($v['error'])){$detail=$v['error'];return null;}
    $detail='Response received';$usage=['input_tokens'=>100,'output_tokens'=>30,'cached_tokens'=>50];return json_encode($v,JSON_UNESCAPED_UNICODE);
}
require __DIR__.'/../knowledge116.php';
require __DIR__.'/../agent121.php';
require __DIR__.'/../agent1214.php';
require __DIR__.'/../advanced1214.php';
function ck14($ok,$label){if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
function envelope14($reply,$ids=[],$lang='English',$script='Latin',$extra=[]){return array_merge(['intent'=>$ids?'answer':'social','reply'=>$reply,'sources'=>$ids,'language'=>$lang,'script'=>$script,'explicit'=>false,'target_is_english'=>$lang==='English'],$extra);}
function turn14($q,$docs,$history=[],$permit=true,$provider='gemini'){
    global $queue,$calls;$calls=[];$stats=[];$detail='';$prices=[];$identity=[];$action=null;$used=[];$excerpts=[];
    $reply=crma1214_generate($q,[],[],['provider'=>$provider],$history,$docs,$detail,function()use($permit){return $permit;},$prices,$identity,$action,false,$used,$excerpts,$stats);
    return compact('reply','detail','stats','identity','action','used','excerpts','prices');
}
$docs=[['id'=>7,'title'=>'Services and pricing','text'=>'Poster design services. Instagram artwork costs ₹2,500 including tax. Two revision rounds.']];
$history=[['role'=>'user','text'=>'தமிழில் பதில் சொல்லுங்கள்'],['role'=>'assistant','text'=>'வணக்கம்']];
foreach(['gemini','openai','anthropic','groq','openrouter','custom'] as $provider){
    $queue=[envelope14('We offer poster design.',['d7p0'])];
    $r=turn14('What services do you offer?',$docs,$history,true,$provider);
    ck14($r['reply']==='We offer poster design.'&&$r['stats']['calls']===1&&count($calls)===1&&$calls[0]['provider']===$provider&&$r['stats']['input_tokens']===100&&$r['stats']['cached_tokens']===50,'single grounded provider request '.$provider);
}
$queue=[envelope14('Poster design pannalaam.',['d7p0'],'Romanized Tamil')];
$r=turn14('Poster design venum.',$docs,$history);
ck14($r['reply']==='Poster design pannalaam.'&&$r['stats']['calls']===1,'Tanglish output with previous Tamil history');
$queue=[envelope14('Poster design kar sakte hain.',['d7p0'],'Romanized Hindi')];
ck14(turn14('Mujhe poster chahiye.',$docs,$history)['reply']==='Poster design kar sakte hain.','Hinglish output');
$queue=[envelope14('வணக்கம்',[],'Tamil','Tamil'),envelope14('Hello!')];
$r=turn14('Hello',$docs,$history);
ck14($r['reply']==='Hello!'&&$r['stats']['calls']===2,'wrong native script repaired in one extra request');
$queue=[envelope14('We can help.',['d7p0'],'English','Latin',['price_request'=>true,'reference_excerpts'=>[['id'=>'d7p0','text'=>'Instagram artwork costs ₹2,500 including tax.']]])];
$r=turn14('How much does Instagram artwork cost?',$docs);
ck14($r['reply']==='We can help.'&&$r['excerpts'][0]['text']==='Instagram artwork costs ₹2,500 including tax.'&&$r['prices']===[],'exact approved document price and tax excerpt, not an auto quote');
$queue=[envelope14('We can help.',['d7p0'],'English','Latin',['reference_excerpts'=>[['id'=>'d7p0','text'=>'Instagram artwork costs ₹9,000.']]])];
ck14(turn14('Price?',$docs,[],false)['reply']===null,'fabricated price excerpt rejected');
$queue=[envelope14('We charge ₹9,000.',['d7p0'])];
ck14(turn14('Price?',$docs,[],false)['reply']===null,'fabricated prose price rejected');
// Synthetic pricing fixtures, not the live customer's pricing or documents.
$priced=[['id'=>35,'title'=>'Reviewed rate sheet','text'=>"PRICE | Poster design | INR 1,234 per artwork | Indicative rate; confirm scope and applicable tax.\nPRICE | Website design | Starting from INR 23,450 per site | Scope dependent.\nPRICE | Campaign package | Up to INR 4,567 per month | Confirm scope.\nDelivery terms depend on project scope."]];
$ps=crma121_sources('',[],[],[],$priced);
ck14(count($ps)===4&&$ps[0]['kind']==='reference_price'&&$ps[1]['rate']==='Starting from INR 23,450 per site'&&$ps[2]['rate']==='Up to INR 4,567 per month','structured reviewed rates preserve amount, unit and qualifiers');
ck14(crma1215_price_row('PRICE | Poster | INR 10 | https://example.test')===null,'structured price cannot inject payment link');
$queue=[envelope14('Here is the listed rate.',['d35p0'],'English','Latin',['price_request'=>true])];
$r=turn14('How much is a poster?',$priced);
ck14($r['reply']==='Here is the listed rate.'&&$r['excerpts'][0]['kind']==='price'&&$r['excerpts'][0]['text']==='Poster design — INR 1,234 per artwork | Indicative rate; confirm scope and applicable tax.'&&$r['prices']===[],'model-selected approved price displayed without copied amount or fixed quote');
$queue=[envelope14('This is a given website rate.',['d35p1','d35p2'],'English','Latin',['price_request'=>true])];
$r=turn14('Compare website and campaign package pricing.',$priced);
ck14(count($r['excerpts'])===2&&strpos($r['excerpts'][0]['text'],'Starting from')!==false&&strpos($r['excerpts'][1]['text'],'Up to')!==false,'multiple price cards preserve conditions');
$queue=[envelope14('We provide poster design.',['d35p0'])];
ck14(turn14('Do you design posters?',$priced)['excerpts']===[],'no unsolicited price card');
$queue=[envelope14('The rate is INR 1,234.',['d35p0'],'English','Latin',['price_request'=>true]),envelope14('See the listed artwork rate.',['d35p0'],'English','Latin',['price_request'=>true])];
$r=turn14('What is the poster price?',$priced);
ck14($r['stats']['calls']===2&&$r['reply']==='See the listed artwork rate.'&&count($r['excerpts'])===1,'price prose validation repaired without allowing unverified currency');
$queue=[envelope14('We design posters.',['d7p0']),envelope14('போஸ்டர் வடிவமைப்பில் உதவலாம்.',['d7p0'],'Tamil','Tamil')];
$r=turn14('போஸ்டர் வடிவமைப்பு வேண்டும்.',$docs,[['role'=>'assistant','text'=>'We can help.']]);
ck14($r['stats']['calls']===2&&$r['reply']==='போஸ்டர் வடிவமைப்பில் உதவலாம்.','native Tamil switch repairs incorrectly reported Latin language');
$queue=[envelope14('We design posters.',['d7p0'],'Tamil','Mixed')];
ck14(turn14('போஸ்டர் வடிவமைப்பு வேண்டும்.',$docs,[],false)['reply']===null,'Mixed script label cannot bypass native response check');
$queue=[envelope14('We can help.',['d35p0'],'English','Latin',['price_request'=>true,'reference_excerpts'=>[['id'=>'d35p0','text'=>'INR 9,999 per artwork']]])];
ck14(turn14('Price?',$priced,[],false)['reply']===null,'model cannot substitute a fabricated price row excerpt');
$queue=[envelope14('Please verify your email.',[],'English','Latin',['intent'=>'clarify','next_action'=>'recover'])];
ck14(turn14('Show my existing project',$docs)['action']==='recover','private project flow retained');
$queue=[envelope14('Hello Achu!',[],'English','Latin',['identity'=>['name'=>'Achu','business'=>'Cedar']])];
ck14(turn14('Hi my name is Achu, my business is Cedar.',$docs)['identity']===['name'=>'Achu','business'=>'Cedar'],'self-reported identity retained');
$large=[];for($i=1;$i<=12;$i++)$large[]=['id'=>$i,'title'=>'Approved reference '.$i,'text'=>str_repeat("Topic information in source $i. ",4200).($i===12?' Unique packaging dieline artwork policy: commercial usage permitted.':'')];
$source=crma121_sources('',[],[],[],$large);$target=null;foreach($source as $s)if(strpos($s['text'],'Unique packaging dieline artwork policy')!==false)$target=$s['id'];
ck14(is_string($target),'tail of large document is indexed');
$queue=[['terms'=>'packaging dieline artwork commercial usage policy'],envelope14('Commercial usage pannalaam.',[$target],'Romanized Tamil')];
$r=turn14('Packaging design use panna mudiyuma?',$large);
ck14($r['reply']==='Commercial usage pannalaam.'&&$r['stats']['calls']===2&&$r['stats']['input_bytes']<=48000&&count($calls[1]['input']['approved_sources'])<=18,'large corpus translation and full-corpus ranking reaches late passage in two calls');
$queue=[['terms'=>'packaging dieline artwork commercial usage policy'],envelope14('It costs ₹999.',[$target]),envelope14('Commercial usage pannalaam.',[$target],'Romanized Tamil')];
$r=turn14('Packaging design use panna mudiyuma?',$large);
ck14($r['reply']==='Commercial usage pannalaam.'&&$r['stats']['calls']===3,'large corpus allows one bounded repair after retrieval');
$queue=[['terms'=>'packaging dieline']];
ck14(turn14('Packaging?',$large,[],false)['reply']===null&&count($calls)===1,'revoked authorization blocks second request');
ck14(strlen(crma116_text(str_repeat('a',150000)))===150000,'large original not silently truncated at 100KB');
try{crma116_text(str_repeat('a',262145));throw new LogicException('limit failed');}catch(RuntimeException $e){ck14(true,'explicit text limit');}
ck14(crma1214_metadata('nested/__MACOSX/._file.txt')&&crma1214_metadata('nested/.DS_Store')&&!crma1214_metadata('nested/file.txt'),'archive metadata suppression');
$job=['phase'=>'scan','queue'=>[['id'=>'root','key'=>'','path'=>'Root','depth'=>0]],'visited'=>[],'files'=>[],'errors'=>[],'imports'=>[],'imported'=>0,'category'=>'other'];
crma1214_drive_job_scan($job);crma1214_drive_job_scan($job);
ck14($job['phase']==='review'&&count($job['visited'])===2&&count($job['files'])===1&&isset($job['files']['file']),'recursive scan follows child, skips metadata and cycle');
$job['imports']=['file'];$job['phase']='import';crma1214_drive_job_import($job);
ck14($job['phase']==='done'&&$job['imported']===1&&$job['files']['file']['status']==='Stored — review text','one selected import per step remains private');
ck14(crma1214_percentile([100,200,300,400,500],0.5)===300&&crma1214_percentile([100,200,300,400,500],0.95)===500,'median and p95 timing computation');
$vecA=array_fill(0,768,0.0);$vecA[0]=1.0;$vecB=array_fill(0,768,0.0);$vecB[1]=1.0;
$a=crma14_vector($vecA);$b=crma14_vector($vecB);
ck14(is_string($a)&&count(crma14_vector_decode($a))===768&&crma14_vector(array_fill(0,768,0))===null&&crma14_vector([1,2])===null,'normalized embeddings and invalid vector rejection');
$http14=['code'=>200,'body'=>['data'=>[['index'=>1,'embedding'=>$vecB],['index'=>0,'embedding'=>$vecA]]]];
$out=crma14_embeddings(['provider'=>'openai','model'=>'text-embedding-3-small'],['alpha','beta']);
ck14($out===[$a,$b]&&$req14['body']['dimensions']===768&&$req14['redirection']===0,'OpenAI embeddings request and index-order validation');
$http14=['code'=>200,'body'=>['embeddings'=>[['values'=>$vecA]]]];
$out=crma14_embeddings(['provider'=>'gemini','model'=>'gemini-embedding-001'],['alpha'],true);
ck14($out===[$a]&&$req14['body']['requests'][0]['taskType']==='RETRIEVAL_QUERY'&&$req14['body']['requests'][0]['outputDimensionality']===768,'Gemini retrieval query embedding route');
$http14=['code'=>200,'body'=>['embeddings'=>[['values'=>[1,2]]]]];
ck14(crma14_embeddings(['provider'=>'gemini','model'=>'gemini-embedding-001'],['alpha'])===null,'malformed embedding response fails closed');
$src=[['id'=>'d1p0','kind'=>'document','title'=>'Guide','text'=>'Poster design'],['id'=>'d2p0','kind'=>'document','title'=>'Policy','text'=>'Delivery rules']];
$idx=[crma14_semantic_key($src[0])=>$a,crma14_semantic_key($src[1])=>$b];
$ranked=crma14_hybrid_rank($src,'delivery',[],$idx,$b);
ck14($ranked[0]['id']==='d2p0','hybrid vector and lexical retrieval ranks matching passage');
$edited=$src[1];$edited['text']='Different content';ck14(crma14_semantic_key($edited)!==crma14_semantic_key($src[1]),'edited source cannot reuse stale index entry');
$cases=crma14_eval_parse("English\tLatin\t7\tposter\tWhat services?\nTamil\tTamil\t7\t\tஎன்ன சேவை?\nTanglish\tLatin\t7\t\tEnna service?\nHindi\tDevanagari\t7\t\tक्या सेवा?\nHinglish\tLatin\t7\t\tKya service?");
ck14(count($cases)===5&&crma14_eval_parse("invalid")==null,'multilingual benchmark cases parsed');
$score=crma14_eval_score($cases[0],['answer'=>'We offer poster design.','sources'=>['d7p0'],'ms'=>400]);
ck14($score['pass']&&$score['citation']&&$score['script']&&$score['phrase'],'benchmark citation script and literal fact');
$score=crma14_eval_score($cases[1],['answer'=>'English answer','sources'=>['d8p0']]);
ck14(!$score['pass']&&!$score['citation']&&!$score['script'],'benchmark detects wrong document and script');
$job=crma14_sync_new_job(['link'=>['id'=>'root','key'=>'','kind'=>'folder'],'generation'=>'test','category'=>'other']);
ck14($job['phase']==='scan'&&count($job['queue'])===1,'background folder subscription starts scan');
$job=crma14_sync_new_job(['link'=>['id'=>'file','key'=>'','kind'=>'document'],'generation'=>'test','category'=>'other']);
ck14($job['phase']==='import'&&$job['imports']===['file'],'background file subscription starts download');
if(crma14_ocr_supported()){
    $raw=file_get_contents(__DIR__.'/fixtures/scanned.pdf');
    $ocr=crma14_ocr_pdf($raw,'eng');ck14(stripos($ocr,'Approved synthetic packaging service')!==false,'local scanned PDF OCR recovers actual image text');
    try{crma14_ocr_pdf('invalid','eng');throw new LogicException('invalid OCR accepted');}catch(RuntimeException $e){ck14(true,'invalid OCR input rejected');}
}else echo "SKIP OCR host dependencies absent\n";
echo "All fast and advanced route tests passed\n";
