<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);
function add_action(...$args){} function add_filter(...$args){}
function get_option($k,$d=false){global $opts14;return $opts14[$k]??$d;}
function crma118_secret($id){return 'synthetic-key';}
function crma118_fingerprint($id){return 'synthetic-finger-'.$id;}
function crma122_chat_state($cfg){return ['external_ai'=>true,'provider'=>$cfg['provider']??''];}
function crma_decrypt($s){return $s;}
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
    global $queue,$calls;$calls[]=['input'=>json_decode($input,true),'provider'=>$cfg['provider'],'timeout'=>$cfg['request_timeout']??0,'prompt'=>$prompt];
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
$brief='Instagram poster, three artworks, food promotion, next Friday. What is the price?';
$evidence=['requirements_ready'=>true,'requirement_evidence'=>['deliverable'=>'Instagram poster','scope'=>'three artworks','purpose'=>'food promotion','timeline'=>'next Friday'],'price_request'=>true];
$queue=[envelope14('For your project, the approved information is [[RATE:d7p0]]',['d7p0'],'English','Latin',$evidence+['reference_excerpts'=>[['id'=>'d7p0','text'=>'Instagram artwork costs ₹2,500 including tax.']]])];
$r=turn14($brief,$docs);
ck14($r['reply']==='For your project, the approved information is Instagram artwork costs ₹2,500 including tax.'&&$r['excerpts']===[]&&$r['prices']===[],'exact approved document price and tax inline after complete brief');
$queue=[envelope14('We can help.',['d7p0'],'English','Latin',['reference_excerpts'=>[['id'=>'d7p0','text'=>'Instagram artwork costs ₹9,000.']]])];
ck14(turn14('Price?',$docs,[],false)['reply']===null,'fabricated price excerpt rejected');
$queue=[envelope14('We charge ₹9,000.',['d7p0'])];
ck14(turn14('Price?',$docs,[],false)['reply']===null,'fabricated prose price rejected');
// Synthetic pricing fixtures, not live customer data.
$priced=[['id'=>35,'title'=>'Reviewed rate sheet','text'=>"PRICE | Poster design | INR 1,234 per artwork | Indicative rate; confirm scope and applicable tax.\nPRICE | Website design | Starting from INR 23,450 per site | Scope dependent.\nPRICE | Campaign package | Up to INR 4,567 per month | Confirm deliverables.\nDesign services."]];
$ps=crma121_sources('',[],[],[],$priced);
ck14(count($ps)===4&&$ps[0]['kind']==='reference_price'&&$ps[1]['rate']==='Starting from INR 23,450 per site'&&$ps[2]['rate']==='Up to INR 4,567 per month','structured rates preserve qualifications');
ck14(crma1215_price_row('PRICE | Poster | INR 10 | https://example.test')===null,'structured price cannot inject payment link');
$queue=[envelope14('What is the poster for?',[],'English','Latin',['intent'=>'clarify','price_request'=>true])];
$r=turn14('How much is a poster?',$priced);
ck14($r['reply']==='What is the poster for?'&&$r['prices']===[]&&$r['excerpts']===[],'price-only request clarifies and does not expose rate');
$queue=[envelope14('The indicative rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$evidence)];
$r=turn14($brief,$priced);
ck14($r['reply']==='The indicative rate is INR 1,234 per artwork (Indicative rate; confirm scope and applicable tax).'&&$r['excerpts']===[]&&$r['prices']===[],'approved amount and qualifiers embedded in single reply');
// Reproduce the live two-turn poster conversation with a synthetic approved rate.
// The previous validator rejected a provider's redundant exact structured excerpt.
$liveBrief='I need 1 Instagram social media poster for a new food brand’s product launch, square 1080x1080, targeting young adults, with brand assets and text supplied, due next Friday. What is the listed rate for that scope?';
$liveEvidence=['requirements_ready'=>true,'requirement_evidence'=>['deliverable'=>'Instagram social media poster','scope'=>'square 1080x1080','purpose'=>'targeting young adults','timeline'=>'next Friday'],'price_request'=>true];
// The evidence spans must be distinct and non-overlapping.
$liveHistory=[['role'=>'user','text'=>'What is your listed price for a social media poster?'],['role'=>'assistant','text'=>'Could you please let me know your desired service scope, target audience, timeline, and how many social media posters you need?']];
$approvedRate='INR 1,234 per artwork';
$expected='For your brief, the indicative rate is INR 1,234 per artwork (Indicative rate; confirm scope and applicable tax).';
$queue=[envelope14('For your brief, the indicative rate is [[ rate : d35p0 ]].',['d35p0'],'English','Latin',$liveEvidence+['reference_excerpts'=>[['id'=>'d35p0','text'=>$approvedRate]]])];
$r=turn14($liveBrief,$priced,$liveHistory);
ck14($r['reply']===$expected&&$r['stats']['calls']===1&&$r['prices']===[]&&$r['excerpts']===[],'live-shaped poster brief: redundant exact structured excerpt and whitespace accepted without extra card');
ck14(strpos($calls[0]['prompt'],'No markup, source IDs or raw source dumps.')===false&&strpos($calls[0]['prompt'],'For reference_price and service kinds ALWAYS omit reference_excerpts')!==false,'pricing prompt no longer contradicts required rate IDs');
$queue=[envelope14('For your brief, the indicative rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$liveEvidence+['reference_excerpts'=>['id'=>'d35p0','text'=>$approvedRate]])];
ck14(turn14($liveBrief,$priced,$liveHistory)['reply']===$expected,'single excerpt object normalized without trusting model price');
$queue=[envelope14('For your brief, the indicative rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$liveEvidence+['reference_excerpts'=>[['id'=>'d35p0','text'=>'INR 9,999 per artwork']]])];
$r=turn14($liveBrief,$priced,$liveHistory,false);
ck14($r['reply']===null&&strpos($r['detail'],'Invalid pricing excerpt')!==false,'altered structured rate fails with specific diagnosis');
$queue=[envelope14('For your brief, the indicative rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$liveEvidence+['reference_excerpts'=>[['id'=>'d35p0','text'=>$approvedRate]]])];
ck14(turn14('How much is one poster?',$priced,[],false)['reply']===null,'normalized structured excerpt cannot bypass requirements gate');
$queue=[envelope14('For your brief, the indicative rate is [[RATE:Poster design]].',['d35p0'],'English','Latin',$liveEvidence),envelope14('For your brief, the indicative rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$liveEvidence)];
$r=turn14($liveBrief,$priced,$liveHistory);
ck14($r['reply']===$expected&&$r['stats']['calls']===2&&strpos($calls[1]['prompt'],'Invalid pricing placeholder')!==false,'malformed token gets targeted one-request repair');
$queue=[envelope14('For your brief, the indicative rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$liveEvidence)];
$r=turn14('Please confirm the indicative listed price for the single poster with the scope I provided.',$priced,array_merge($liveHistory,[['role'=>'user','text'=>$liveBrief]]));
ck14($r['reply']===$expected,'live-shaped follow-up retrieves exact approved pricing using previous user brief');
$queue=[envelope14('For your brief, the indicative rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$liveEvidence+['reference_excerpts'=>[['id'=>'d35p0','text'=>$approvedRate],['id'=>'d35p0','text'=>$approvedRate]]])];
ck14(turn14($liveBrief,$priced,$liveHistory,false)['reply']===null,'duplicate excerpt remains rejected');
$queue=[envelope14('For your brief, the indicative rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$liveEvidence+['reference_excerpts'=>null])];
ck14(turn14($liveBrief,$priced,$liveHistory)['reply']===$expected,'null optional excerpt accepted for server-owned rate');
$queue=[envelope14('The rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$evidence)];
ck14(turn14('How much is a poster?',$priced,[],false)['reply']===null,'fabricated requirement evidence cannot release price');
$queue=[envelope14('The rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$evidence)];
ck14(turn14('How much is a poster?',$priced,[['role'=>'assistant','text'=>$brief]],false)['reply']===null,'assistant text cannot establish requirements');
$queue=[envelope14('The rate is [[RATE:d35p0]].',['d35p0'],'English','Latin',$evidence)];
ck14(strpos(turn14('What is the price?',$priced,[['role'=>'user','text'=>$brief]])['reply'],'INR 1,234')!==false,'user history establishes requirements');
$queue=[envelope14('The rate is [[RATE:d35p1]].',['d35p0'],'English','Latin',$evidence)];
ck14(turn14($brief,$priced,[],false)['reply']===null,'uncited price token rejected');
$queue=[envelope14('We provide poster design.',['d35p0'])];
ck14(turn14('Do you design posters?',$priced)['excerpts']===[],'no unsolicited price card');
$queue=[envelope14('The rate is INR 1,234.',['d35p0'],'English','Latin',['price_request'=>true]),envelope14('What is your intended audience?',[],'English','Latin',['intent'=>'clarify'])];
$r=turn14('What is the poster price?',$priced);
ck14($r['stats']['calls']===2&&$r['reply']==='What is your intended audience?'&&$r['excerpts']===[],'early direct pricing rejected and repaired with a question');
ck14(!crma14_links_safe('Go to evil . com',[])&&!crma14_payment_claim_safe('Your money reached us')&&!crma123_number_safe('இரண்டாயிரத்து ஐந்நூறு ரூபாய்','answer',[]),'PDF adversarial examples blocked by targeted filters');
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
// Ready index but query endpoint unavailable: use the same translated lexical
// plan, then the final answer, with no fourth request or local language map.
$semanticDocs=[];for($i=1;$i<=24;$i++)$semanticDocs[]=['id'=>$i,'title'=>'General reference '.$i,'text'=>str_repeat('Generic approved information. ',80)];
$semanticDocs[]=['id'=>99,'title'=>'Reviewed price list','text'=>'PRICE | Poster design | INR 1,234 per artwork | Indicative listed rate; confirm scope.'];
$semanticSources=crma121_sources('',[],[],[],$semanticDocs);$semanticIndex=[];foreach($semanticSources as $s)$semanticIndex[crma14_semantic_key($s)]=$a;
$opts14=['crma14_embedding_enabled'=>['provider'=>'gemini','finger'=>'synthetic-finger-gemini'],'crma14_embedding_index'=>json_encode(['finger'=>'synthetic-finger-gemini','model'=>'gemini-embedding-001','items'=>$semanticIndex])];
$http14=['code'=>503,'body'=>[]];$queue=[['terms'=>'poster design price','language'=>'Tamil','script'=>'Tamil','explicit'=>false,'target_is_english'=>false],envelope14('இது பட்டியல் விலை.',['d99p0'],'Tamil','Tamil',['price_request'=>true])];
$r=turn14('சுவரொட்டி விலை என்ன?',$semanticDocs);
ck14($r['reply']==='இது பட்டியல் விலை.'&&$r['stats']['calls']===3&&count($calls)===2&&$calls[0]['timeout']<=6&&$r['excerpts']===[]&&$r['prices']===[],'failed query embedding falls back to translated retrieval within three requests');
$opts14=[];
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
$config=['link'=>['id'=>'root','key'=>'','kind'=>'folder'],'generation'=>'test','category'=>'other'];
$old=['generation'=>'test','phase'=>'done','files'=>['still'=>['path'=>'Old/Still.txt'],'gone'=>['path'=>'Old/Gone.txt']]];
$job=crma14_sync_new_job($config,$old);$job['files']=['still'=>['path'=>'Renamed/Still.txt'],'new'=>['path'=>'New.txt']];
crma14_sync_reconcile($job);
ck14(!$job['scan_incomplete']&&$job['missing_files']===['gone'=>'Old/Gone.txt']&&$job['known_files']['still']==='Renamed/Still.txt','complete scan reports previously observed missing file but retains its reference metadata');
$job['phase']='done';$retry=crma14_sync_new_job($config,$job);$retry['files']=[];$retry['errors']=['Folder listing may be incomplete'];crma14_sync_reconcile($retry);
ck14($retry['scan_incomplete']&&$retry['missing_files']===['gone'=>'Old/Gone.txt']&&isset($retry['known_files']['still']),'incomplete scan retains prior warning without declaring newly unseen files missing');
$retry['phase']='done';$again=crma14_sync_new_job($config,$retry);$again['files']=['still'=>['path'=>'Renamed/Still.txt'],'new'=>['path'=>'New.txt'],'gone'=>['path'=>'Restored/Gone.txt']];crma14_sync_reconcile($again);
ck14(!$again['missing_files']&&!$again['scan_incomplete'],'restored Drive file resolves warning');
$different=crma14_sync_new_job(array_merge($config,['generation'=>'new-job']),$job);
ck14(empty($different['known_files'])&&empty($different['missing_files']),'new Drive subscription never reuses unrelated manifest');
$bounded=['files'=>[],'known_files'=>[],'errors'=>[]];for($i=0;$i<120;$i++){$bounded['files']['new'.$i]=['path'=>'Current/'.$i];$bounded['known_files']['old'.$i]='Prior/'.$i;}
crma14_sync_reconcile($bounded);ck14(count($bounded['known_files'])===120&&count($bounded['missing_files'])===120&&$bounded['manifest_limited'],'Drive manifest and warnings bounded with explicit limit status');
$job=crma14_sync_new_job(['link'=>['id'=>'file','key'=>'','kind'=>'document'],'generation'=>'test','category'=>'other']);
ck14($job['phase']==='import'&&$job['imports']===['file'],'background file subscription starts download');
if(crma14_ocr_supported()){
    $raw=file_get_contents(__DIR__.'/fixtures/scanned.pdf');
    $ocr=crma14_ocr_pdf($raw,'eng');ck14(stripos($ocr,'Approved synthetic packaging service')!==false,'local scanned PDF OCR recovers actual image text');
    try{crma14_ocr_pdf('invalid','eng');throw new LogicException('invalid OCR accepted');}catch(RuntimeException $e){ck14(true,'invalid OCR input rejected');}
}else echo "SKIP OCR host dependencies absent\n";
echo "All fast and advanced route tests passed\n";
