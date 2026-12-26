<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);
function crma_normal($s){return strtolower(trim($s));}
function wp_json_encode($v){return json_encode($v);}
function crma_provider_call($cfg,$prompt,$input,$key,&$detail,$tokens){global $received,$mock_queue,$mock_count;$mock_count=($mock_count??0)+1;$received=json_decode($input,true);$detail='Response received';if(!empty($mock_queue))return array_shift($mock_queue);return '{"intent":"answer","reply":"Good morning! We design event posters. What is the poster for?","sources":["d7p0"]}';}
require __DIR__.'/../knowledge116.php';
require __DIR__.'/../agent121.php';
function check121($ok,$name){if(!$ok)throw new RuntimeException($name);echo "PASS $name\n";}
$docs=[['id'=>7,'title'=>'Poster design','text'=>'Approved event poster design and social media artwork.']];
$history=['I need posters'];$sources=crma121_sources('Good morning I need poster designs',$history,[],[],$docs);
check121($sources[0]['id']==='d7p0','document retrieval');
$detail='';$out=crma121_generate('good morning i need poster designs',[],[],['provider'=>'gemini'],$history,$docs,$detail);
check121($out==='Good morning! We design event posters. What is the poster for?'&&strpos(json_encode($received),'Approved event poster design')!==false,'natural grounded Gemini response');
check121($received['history']===$history,'conversation context included');
check121(crma121_parse('{"intent":"answer","reply":"Yes","sources":["private"]}',$sources)===null,'unknown sources refused');
check121(crma121_parse('{"intent":"clarify","reply":"What type of poster is it for?","sources":[]}',$sources)!==null,'clarification without catalogue');
check121(crma121_parse('{"intent":"answer","reply":"It costs ₹50","sources":["d7p0"]}',$sources)===null,'model price refused');
check121(crma121_parse('{"intent":"decline","reply":"I can help with your next business project.","sources":[]}',$sources)==='I can help with your next business project.','provider decline preserved verbatim');
check121(strpos(crma121_redact('mail me at user@example.com +91 9876543210'),'example.com')===false,'email redaction');

check121(crma121_parse('{"intent":"answer","reply":"We can help with [redacted]","sources":["d7p0"]}',$sources)===null,'redaction marker refused');
$catalogue=[['id'=>3,'title'=>'Poster artwork','description'=>'Event poster design','price'=>120000]];
$selected=crma121_sources('poster design',[],[],$catalogue,$docs);
$priced='{"intent":"answer","reply":"We can help with poster artwork.","sources":["s3"]}';
check121(crma121_parse($priced,$selected,'poster design')==='We can help with poster artwork.','no unsolicited price');
check121(crma121_parse(str_replace('"sources"','"price_request":true,"sources"',$priced),$selected,'poster design price',$reason,$verifiedPrices)==='We can help with poster artwork.'&&$verifiedPrices===[['title'=>'Poster artwork','price_inr'=>'1200.00']],'exact catalogue price separate from provider prose');
$overview=crma121_sources('What services do you offer?',[],[],[],[['id'=>10,'title'=>'Company profile','text'=>'We create launch artwork and event displays.']]);
check121(($overview[0]['id']??'')==='d10p0','approved company overview retrieved');
$mock_queue=['not valid JSON','{"intent":"answer","reply":"We design event posters. What is your audience?","sources":["d7p0"]}'];
$before=$mock_count;$budget=0;
$out=crma121_generate('poster designs',[],[],['provider'=>'gemini'],[],$docs,$detail,function()use(&$budget){$budget++;return true;});
check121($out==='We design event posters. What is your audience?'&&$mock_count===$before+2&&$budget===1,'one budgeted repair returns real provider reply');
$mock_queue=['not valid JSON'];$before=$mock_count;
check121(crma121_generate('poster designs',[],[],['provider'=>'gemini'],[],$docs,$detail,function(){return false;})===null&&$mock_count===$before+1,'no retry without budget');

foreach(['heyy','hii','hiii','heyyy','hellooo','Hey there!','Hiya','hey gud morning'] as $greeting){
    $mock_queue=['{"intent":"social","reply":"Hey! Happy to chat. How can I help your business?","sources":[]}'];
    $before=$mock_count;$detail='';
    $out=crma121_generate($greeting,[],[],['provider'=>'gemini'],$history,$docs,$detail);
    check121($out==='Hey! Happy to chat. How can I help your business?'&&$mock_count===$before+1&&$detail==='Response received','valid AI greeting passes unchanged: '.$greeting);
}
check121(crma121_sources('heyy I need a poster design',[],[],[],$docs)[0]['id']==='d7p0','mixed greeting retrieves documents');
$mock_queue=['{"intent":"answer","reply":"We can help.","sources":[]}'];$detail='';
check121(crma121_generate('poster design',[],[],['provider'=>'gemini'],[],$docs,$detail)===null&&$detail==='Invalid conversational response: Answer missing approved source citations','diagnostics identify missing citations without logging provider response');
$mock_queue=['garbage'];$detail='';
check121(crma121_generate('hii',[],[],['provider'=>'gemini'],[],$docs,$detail)===null&&$detail==='Invalid conversational response: Invalid JSON or response structure','malformed JSON gets specific diagnostic');

$industry=[['id'=>'d1p0','kind'=>'document','title'=>'Company profile','text'=>'D2C, B2B and B2C businesses and e-commerce.']];
check121(crma121_parse('{"intent":"answer","reply":"We work with D2C, B2B and B2C brands.","sources":["d1p0"]}',$industry,'What industries do you work with?',$reason)==='We work with D2C, B2B and B2C brands.','approved industry acronyms not mistaken for prices');
check121(crma121_parse('{"intent":"answer","reply":"We charge 5000 for D2C brands.","sources":["d1p0"]}',$industry,'What industries do you work with?',$reason)===null&&$reason==='Reply contains unsupported numeric content','price without currency remains refused');
check121(crma121_parse('{"intent":"answer","reply":"We charge ₹5000.","sources":["d1p0"]}',$industry,'How much?',$reason)===null&&$reason==='Reply contains unverified currency or monetary amount','currency guard diagnostics');
check121(crma121_parse('{"intent":"answer","reply":"Visit https://example.test.","sources":["d1p0"]}',$industry,'What do you do?',$reason)===null&&$reason==='Reply contains unapproved link','link guard diagnostics');
// Arbitrary industry, arbitrary language, no local semantic rules.
$novel=[['id'=>91,'title'=>'Laboratory profile','text'=>'The lab offers cryogenic microscopy and sample imaging.']];
$mock_queue=[json_encode(['intent'=>'answer','reply'=>'Podemos ayudar con microscopía criogénica.','sources'=>['d91p0'],'identity'=>['name'=>'Ana Ruiz','business'=>'Laboratorio Sol']])];
$detail='';$out=crma121_generate('Soy Ana Ruiz de Laboratorio Sol. ¿Hacen microscopía?',[],[],['provider'=>'gemini'],[],$novel,$detail,null,$prices,$identity);
check121($out==='Podemos ayudar con microscopía criogénica.'&&$identity===['name'=>'Ana Ruiz','business'=>'Laboratorio Sol'],'provider owns arbitrary language and identity');
check121(crma128_identity(['name'=>'Invented','business'=>'Laboratorio Sol'],'Soy Ana Ruiz de Laboratorio Sol.')===['name'=>'','business'=>'Laboratorio Sol'],'identity must exist in current message');
check121(crma121_sources('unrelated',[],[],[],$novel)===crma121_sources('hello',[],[],[],$novel),'context independent of dictionary or language');
$big=[['id'=>99,'title'=>'Large context','text'=>str_repeat('source paragraph ',20000)]];
$before=$mock_count;
check121(crma121_generate('hello',[],[],['provider'=>'gemini'],[],$big,$detail)===null&&$mock_count===$before&&strpos($detail,'context budget')!==false,'oversized corpus fails explicitly, never silently truncated');


$medium=[['id'=>99,'title'=>'Large context','text'=>str_repeat('source paragraph ',7000)]];$before=$mock_count;$approved=0;
$mock_queue=['{"ids":["d99p4"]}','{"intent":"answer","reply":"The source describes a paragraph.","sources":["d99p4"]}'];
$out=crma121_generate('Please explain the source',[],[],['provider'=>'gemini'],[],$medium,$detail,function()use(&$approved){$approved++;return true;});
check121($out==='The source describes a paragraph.'&&$mock_count===$before+2&&$approved===1&&count($received['approved_sources'])===1&&$received['approved_sources'][0]['id']==='d99p4','large corpus AI selection then full evidence');
$mock_queue=['{"ids":["private"]}'];$before=$mock_count;
check121(crma121_generate('Please explain',[],[],['provider'=>'gemini'],[],$medium,$detail,function(){return true;})===null&&$mock_count===$before+1,'AI selector cannot inject unapproved ID');

$action=null;$prices=[];$identity=[];
check121(crma121_parse('{"intent":"clarify","reply":"Could you clarify your project?","sources":[],"next_action":"enquiry"}',[],'I want a quote',$reason,$prices,$identity,$action)!==null&&$action==='enquiry','provider can suggest a safe opt-in workflow');
check121(crma121_parse('{"intent":"clarify","reply":"Could you clarify your project?","sources":[],"next_action":"checkout"}',[],'I want a quote',$reason,$prices,$identity,$action)!==null&&$action===null,'unsupported model action discarded');

check121(strpos(crma121_prompt(),'latest substantive visitor message')!==false&&strpos(crma121_prompt(),'Tanglish')!==false&&strpos(crma121_prompt(),'switch immediately')!==false,'prompt mandates latest-turn language, romanization and automatic switching');
$prior=[['role'=>'user','text'=>'தமிழில் பதில் சொல்லுங்கள்'],['role'=>'assistant','text'=>'வணக்கம்']];
foreach([['What is my project status?','Please verify your email so I can open your project records.'],['En project status enna?','Unga email verify pannunga; appuram unga project details paakalaam.'],['Mera project status kya hai?','Aap email verify kar dijiye, phir aapke project details khul jayenge.']] as $turn){
 $mock_queue=[json_encode(['intent'=>'clarify','reply'=>$turn[1],'sources'=>[],'next_action'=>'recover'])];
 $result=crma121_generate($turn[0],[],[],['provider'=>'gemini'],$prior,[],$detail,null,$prices,$identity,$action,false);
 check121($result===$turn[1]&&$action==='recover'&&$received['message']===$turn[0]&&$received['customer_verified']===false,'mock language switch and secure recovery '.$turn[0]);
}
$mock_queue=['{"intent":"clarify","reply":"I can show your records securely.","sources":[],"next_action":"recover"}'];
check121(crma121_generate('Show my project',[],[],['provider'=>'gemini'],[],[],$detail,null,$prices,$identity,$action,true)!==null&&$action==='recover'&&$received['customer_verified']===true&&!isset($received['projects']),'only verification boolean reaches provider');
check121(crma121_parse('{"intent":"decline","reply":"That is out of scope.","sources":[],"next_action":"recover"}',[],'Show project',$reason,$prices,$identity,$action)===null&&$action===null,'contradictory decline with recover action rejected');

// Keep this gate working on installations that still have the earlier CI workflow.
$exit1211=0;passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/agent1211.test.php'),$exit1211);
check121($exit1211===0,'isolated current-turn language pipeline regression');

$facts=[['id'=>'d9p0','kind'=>'document','title'=>'Delivery and office hours','text'=>'Open 9 hours. Delivery takes 3 days. Updated 2026-12-24.']];
check121(crma121_parse(json_encode(['intent'=>'answer','reply'=>'Delivery takes 3 days.','sources'=>['d9p0']]),$facts)!==null,'supported ordinary numbers allowed');
check121(crma121_parse(json_encode(['intent'=>'answer','reply'=>'Open 9 hours.','sources'=>['d9p0']]),$facts)!==null,'hours not mistaken for currency');
check121(crma121_parse(json_encode(['intent'=>'answer','reply'=>'Delivery takes 4 days.','sources'=>['d9p0']]),$facts)===null,'unsupported factual number refused');
check121(crma121_parse(json_encode(['intent'=>'answer','reply'=>'It costs five thousand rupees.','sources'=>['d9p0']]),$facts)===null,'spelled monetary value refused');
check121(crma121_parse(json_encode(['intent'=>'answer','reply'=>'Visit attacker.example.','sources'=>['d9p0']]),$facts)===null,'bare external domain refused');
check121(crma121_parse(json_encode(['intent'=>'answer','reply'=>'Your payment was received.','sources'=>['d9p0']]),$facts)===null,'unverified payment status refused');
check121(strpos(crma14_source_redact('Delivery: 2026-12-24; budget: 50000 - 80000; password reset instructions.'),'2026-12-24')!==false,'approved date survives redaction');

$round2=[['id'=>'d10p0','kind'=>'document','title'=>'Business facts','text'=>'Open 9 to 6. Available 24/7. Delivery takes 5 days. We use Node.js and ASP.NET.']];
function round2_parse($reply,$sources=[],$intent='clarify'){
    return crma121_parse(json_encode(['intent'=>$intent,'reply'=>$reply,'sources'=>$intent==='answer'?['d10p0']:[]],JSON_UNESCAPED_UNICODE),$sources);
}
foreach(['ಪೋಸ್ಟರ್‌ಗೆ ಯಾವ ವಿನ್ಯಾಸ ಬೇಕು?','పోస్టర్‌కు ఏ రూపం కావాలి?','👨‍💻','The price depends on what you want us to do.','What budget do you have in mind?','We have received your quotation request.','Once your payment is received, we start work.'] as $reply)
    check121(round2_parse($reply)===$reply,'Round 2 keeps ordinary response: '.$reply);
foreach(['We build Node.js websites.','We use ASP.NET.','Open 9 to 6.','Delivery takes 5 days.','Available 24/7.'] as $reply)
    check121(round2_parse($reply,$round2,'answer')===$reply,'Round 2 cited business fact: '.$reply);
foreach(['Fifty rupees only','It is 5 lakh','ஐந்தாயிரம் ரூபாய்','Go to evil[.]com','Visit evil.рф','Your payment went through successfully','आपका भुगतान सफल हो गया','Visit Node.js','We give a 9 percent discount','Delivery in 24 days','Go to ev‍il.com'] as $reply)
    check121(round2_parse($reply,$round2,'answer')===null,'Round 2 rejects unsupported or unsafe response: '.$reply);
$redacted=crma14_source_redact('Aadhaar 1234 5678 9012 PAN ABCDE1234F Phone 98765 43210. Delivery 2026-12-24.');
check121(strpos($redacted,'1234 5678 9012')===false&&strpos($redacted,'ABCDE1234F')===false&&strpos($redacted,'98765 43210')===false&&strpos($redacted,'2026-12-24')!==false,'Round 2 source identifiers scrubbed; date preserved');
check121(strpos(crma121_redact('PAN ABCDE1234F'),'ABCDE1234F')===false,'visitor PAN redacted');
