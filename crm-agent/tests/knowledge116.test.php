<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function __($text,$domain=''){return $text;}
define('ABSPATH',__DIR__);define('ARRAY_A','ARRAY_A');
function add_action(...$a){} function add_filter(...$a){} function get_option($k,$d=false){global $options;return $options[$k]??$d;}
function sanitize_text_field($v){return trim(strip_tags($v));}function sanitize_textarea_field($v){return trim(strip_tags($v));}function sanitize_file_name($v){return preg_replace('/[^a-zA-Z0-9._-]/','_',$v);}function absint($x){return abs((int)$x);}function wp_json_encode($v){return json_encode($v);}function wp_parse_url($v){return parse_url($v);}function current_user_can($v){return false;}
require __DIR__.'/../core.php';require __DIR__.'/../brand.php';require __DIR__.'/../appearance116.php';require __DIR__.'/../knowledge116.php';require __DIR__.'/../sources.php';require __DIR__.'/../payments.php';require __DIR__.'/../maintenance.php';require __DIR__.'/../workspace.php';
$options=['crma_config'=>['pdf_extract'=>true],'crma_master_key'=>str_repeat('ab',32)];$n=0;function ck($yes,$msg){global $n;if(!$yes)throw new RuntimeException($msg);echo 'PASS '.$msg.PHP_EOL;$n++;}function reject($f,$msg){try{$f();}catch(Throwable $e){ck(true,$msg);return;}ck(false,$msg);}
$dir=$argv[1]??'';function fixture($file){global $dir;$b=file_get_contents($dir.'/'.$file);if(!is_string($b))throw new RuntimeException('Fixture missing');return $b;}
$rows=crma116_archive_rows(fixture('valid.zip'),'pricing');ck(count($rows)===7,'archive imports all seven supported file types');ck($rows[1]['payload']['category']==='pricing','archive category');ck(strpos($rows[1]['payload']['text'],'Packaging')!==false,'CSV extracted');ck($rows[0]['payload']['text']==='Sample business','nested text path');ck(base64_decode($rows[0]['payload']['original'])==='Sample business','original preserved');ck(strlen($rows[0]['payload']['digest'])===64,'content digest');
foreach(['traversal','absolute','backslash','exec','nested','bomb','total','count','duplicate','badjson','badpdf','badencoding','empty','fakeoffice','drivepath','symlink','crc'] as $f)reject(fn()=>crma116_archive_rows(fixture($f.'.zip'),'other'),'reject '.$f.' archive');
reject(fn()=>crma116_extract(fixture('active.docx'),'docx'),'active Office content rejected');
if(crma116_pdf_supported())ck(strpos(crma116_extract(fixture('text.pdf'),'pdf'),'Approved synthetic packaging service')!==false,'real PDF text extracted');else echo "SKIP PDF parser unavailable\n";
if(class_exists('DOMDocument')){ck(strpos(crma116_extract(fixture('sample.docx'),'docx'),'Synthetic service document')!==false,'Word text');ck(strpos(crma116_extract(fixture('sample.xlsx'),'xlsx'),'Packaging')!==false,'spreadsheet text');}else{ck(crma116_extract(fixture('sample.docx'),'docx')==='','Word fallback without DOM');ck(crma116_extract(fixture('sample.xlsx'),'xlsx')==='','spreadsheet fallback without DOM');echo "SKIP Office extraction: DOM extension unavailable\n";}
$bounded=str_repeat('x',CRMA116_MAX_TEXT_BYTES-2);crma116_append_text($bounded,'y',' ');ck(strlen($bounded)===CRMA116_MAX_TEXT_BYTES,'Office extraction exactly accepts byte budget including separator');
reject(function()use(&$bounded){crma116_append_text($bounded,'z');},'Office extraction stops before appending over-limit content');ck(strlen($bounded)===CRMA116_MAX_TEXT_BYTES,'Office limit rejection preserves accumulator');
if(class_exists('DOMDocument')){
    ck(crma116_extract(fixture('shared-small.xlsx'),'xlsx')==="xl/worksheets/sheet1.xml\nA1: Shared service | B1: Shared service\nA2: Second row",'shared-string rich text, repeated cells and inline values retain order');
    foreach(['shared-amplification-row.xlsx','shared-amplification-document.xlsx'] as $file){
        $rejected=false;try{crma116_extract(fixture($file),'xlsx');}catch(RuntimeException $e){$rejected=strpos($e->getMessage(),'Extracted text exceeds 256 KiB')!==false;}
        ck($rejected,'Office repeated shared strings rejected incrementally: '.$file);
    }
}
$services=[['id'=>1,'title'=>'Packaging Design','description'=>'Label and box design','price'=>500000],['id'=>2,'title'=>'Website Design','description'=>'Fixed approved website scope','price'=>2500000]];$faq=[(object)['id'=>1,'question'=>'What is the revision policy?','answer'=>'Two approved revisions.']];
ck(!function_exists('crma116_match')&&!function_exists('crma116_service_reply')&&!function_exists('crma116_context'),'obsolete scripted conversation functions removed');ck(crma_active_provider(['provider'=>'openrouter'])==='rules','upgrade does not call old external AI automatically');ck(crma_active_provider(['provider'=>'openrouter','v116_provider_optin'=>true])==='openrouter','explicit provider opt-in');
$a=crma116_appearance(['header_color'=>'#ffcc00','widget_width'=>'640','font_size'=>'18','quick'=>'no','padding'=>'10000','panel_color'=>'red;display:none','font_family'=>'evil;font-size:1px']);ck($a['header_color']==='#ffcc00'&&$a['widget_width']==='640'&&$a['font_size']==='18','valid appearance fields');ck($a['padding']===''&&$a['panel_color']===''&&$a['font_family']==='','unsafe appearance ignored');$css=crma116_appearance_css(crma116_resolve_appearance([], $a));ck(strpos($css,'--crma-header-ink:#000000;')!==false,'light brand contrast');ck(strpos($css,'--crma-width:640px;')!==false,'appearance stylesheet variables');ck(crma116_resolve_appearance(['appearance'=>['header_color'=>'#ff0000']],['header_color'=>'#00ff00'])['header_color']==='#00ff00','per-widget overrides');
foreach(['https://drive.google.com/drive/folders/Abc123456789','https://drive.google.com/file/d/Abc123456789/view','https://docs.google.com/document/d/Abc123456789/edit'] as $u)ck(crma_drive_id($u)==='Abc123456789','Drive link accepted '.$u);
foreach(['https://evil.example/file/d/Abc123456789','http://drive.google.com/file/d/Abc123456789','https://drive.google.com@evil.example/file/d/Abc123456789','file:///tmp/foo','https://127.0.0.1/drive/folders/Abc123456789'] as $u)ck(crma_drive_id($u)===null,'invalid Drive URL rejected '.$u);
$share=crma1212_drive_link('https://drive.google.com/drive/u/0/folders/Abc123456789?usp=sharing&resourcekey=0-Synthetic_Key');
ck($share===['id'=>'Abc123456789','key'=>'0-Synthetic_Key','kind'=>'folder'],'folder sharing link retains resource key');
ck(crma1212_drive_link('https://drive.google.com/open?id=Abc123456789&resourcekey%5B%5D=bad')===null,'resource key array refused');
ck(crma1212_drive_link('https://docs.google.com/spreadsheets/d/Abc123456789/edit?usp=sharing#gid=42')['kind']==='spreadsheet','Sheets share link');
$public=crma1212_drive_link('https://docs.google.com/document/d/Abc123456789/edit?resourcekey=0-Test');
ck(crma1213_public_url($public)==='https://docs.google.com/document/d/Abc123456789/export?format=txt&resourcekey=0-Test','keyless docs canonical export');
ck(crma1213_public_host('https://doc-test.googleusercontent.com/download')&&!crma1213_public_host('https://googleusercontent.com.evil.test/x')&&!crma1213_public_host('https://accounts.google.com/signin')&&!crma1213_public_host('https://drive.google.com@127.0.0.1/x'),'redirect allowlist excludes sign-in, arbitrary and private hosts');
$plain=['body'=>'Synthetic public services','type'=>'text/plain','disposition'=>'attachment; filename="guide.txt"'];
$pl=crma1213_public_payload($public,$plain,'business');
ck($pl['text']==='Synthetic public services'&&$pl['drive_mode']==='public'&&$pl['drive_kind']==='document','keyless public source extracted');
$bad=$plain;$bad['body']='<!DOCTYPE html><html>Sign in</html>';ck(crma1213_public_payload($public,$bad,'business')===null,'HTML sign-in masquerading as text rejected');
$bad=$plain;$bad['type']='text/html';ck(crma1213_public_payload($public,$bad,'business')===null,'HTML MIME refused');
if(class_exists('DOMDocument')){
$items=crma1213_public_folder_links('<a href="https://drive.google.com/file/d/Abc123456789/view">Guide</a><a href="https://evil.test/file/d/Abc123456789/view">Wrong</a><a href="/drive/folders/Folder12345678">Folder</a><a href="https://drive.google.com/file/d/Abc123456789/view">Duplicate</a>','Parent12345678');
ck(count($items)===2&&$items[1]['folder']===true,'public folder visible links filtered and deduplicated');}
ck(!crma_drive_import('Abc123456789','business'),'non-admin Drive denied');ck(strpos(crma116_redact_message('my OTP is 12345678 and card 4111 1111 1111 1111'),'12345678')===false,'OTP number redaction');ck(strpos(crma116_redact_message('my card 4111 1111 1111 1111'),'4111')===false,'card number redaction');
$p=(object)['order_id'=>'order_abc123','amount'=>500000,'receipt'=>'receipt1'];$data=['id'=>'pay_abc123','order_id'=>'order_abc123','amount'=>500000,'currency'=>'INR','status'=>'captured','captured'=>true,'amount_refunded'=>0];ck(crma_capture_valid($data,$p,'pay_abc123'),'captured payment accepted');foreach(['amount'=>1,'currency'=>'USD','order_id'=>'order_other','status'=>'authorized','captured'=>false,'amount_refunded'=>1] as $k=>$v){$bad=$data;$bad[$k]=$v;ck(!crma_capture_valid($bad,$p,'pay_abc123'),'bad capture rejected '.$k);}$sig=hash_hmac('sha256','order_abc123|pay_abc123','secret');ck(crma_signature_valid('order_abc123','pay_abc123',$sig,'secret'),'valid payment signature');ck(!crma_signature_valid('order_abc123','pay_other',$sig,'secret'),'forged payment signature rejected');
ck(crma_csv_rows("title,description,price_inr\nPackaging,Design,5000\n",['title','description','price_inr'])[0]['price_inr']==='5000','approved CSV columns');ck(crma_csv_rows("wrong,header\nx,y\n",['title','description','price_inr'])===null,'reject wrong CSV headers');
// Real crypto primitive regression, independent of WordPress DB.
$encrypted=crma_encrypt('private test message');ck(crma_decrypt($encrypted)==='private test message','private data encryption round-trip');$raw=base64_decode($encrypted);$raw[30]=chr(ord($raw[30])^1);ck(crma_decrypt(base64_encode($raw))==='','tampered ciphertext rejected');
$expanded=crma116_archive_rows(fixture('expanded-formats.zip'),'other');
ck(count($expanded)===4,'expanded types and nested metadata skipped');
if(class_exists('DOMDocument')){
ck(strpos($expanded[0]['payload']['text'],'Synthetic presentation service')!==false,'PowerPoint text extracted');
ck(strpos($expanded[1]['payload']['text'],'Synthetic open document')!==false,'OpenDocument text extracted');
ck(strpos($expanded[2]['payload']['text'],'Synthetic open sheet')!==false,'OpenDocument spreadsheet extracted');
}
ck(strpos($expanded[3]['payload']['text'],'Packaging')!==false,'Tab separated data extracted');
echo "$n checks passed\n";
