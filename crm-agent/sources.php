<?php
if(!defined('ABSPATH'))exit;
// Discovery reads plugin activation state only; never reads third-party credentials.
function crma_detected_plugins(){ $active=(array)get_option('active_plugins',[]);if(is_multisite())$active=array_merge($active,array_keys((array)get_site_option('active_sitewide_plugins',[])));$groups=['Site Kit by Google'=>['google-site-kit/google-site-kit.php'],'WP Mail SMTP'=>['wp-mail-smtp/wp_mail_smtp.php','wp-mail-smtp-pro/wp_mail_smtp.php'],'FluentSMTP'=>['fluent-smtp/fluent-smtp.php'],'WooCommerce'=>['woocommerce/woocommerce.php'],'Razorpay for WooCommerce'=>['woo-razorpay/woo-razorpay.php'],'Cashfree'=>['cashfree/cashfree.php','cashfree-payment-gateway/cashfree-payment-gateway.php'],'Stripe for WooCommerce'=>['woocommerce-gateway-stripe/woocommerce-gateway-stripe.php'],'Yoast SEO'=>['wordpress-seo/wp-seo.php'],'Rank Math'=>['seo-by-rank-math/rank-math.php'],'Elementor'=>['elementor/elementor.php'],'MonsterInsights'=>['google-analytics-for-wordpress/googleanalytics.php']];$out=[];foreach($groups as $name=>$paths)if(array_intersect($active,$paths))$out[]=$name;return $out;}
function crma_sitekit_report($kind,$days=30){if(!current_user_can('manage_options')||!in_array('Site Kit by Google',crma_detected_plugins(),true))return null;if(!in_array($kind,['ga4','gsc'],true))return null;$days=max(1,min(90,(int)$days));$ga=$kind==='ga4';$end=time()-86400*($ga?1:3);$params=['startDate'=>gmdate('Y-m-d',$end-86400*($days-1)),'endDate'=>gmdate('Y-m-d',$end),'dimensions'=>['date'],'limit'=>100];if($ga)$params['metrics']=['sessions','activeUsers','screenPageViews'];$request=new WP_REST_Request('GET','/google-site-kit/v1/modules/'.($ga?'analytics-4/data/report':'search-console/data/searchanalytics'));$request->set_query_params($params);$response=rest_do_request($request);if(is_wp_error($response)||$response->get_status()!==200)return null;$data=$response->get_data();if(!is_array($data))return null;$raw=$ga?($data['rows']??null):($data['rows']??$data);if(!is_array($raw))return null;$rows=[];foreach(array_slice($raw,0,100) as $r){if(!is_array($r))return null;if($ga){$date=$r['dimensionValues'][0]['value']??'';if(!is_string($date)||!preg_match('/^\d{8}$/D',$date)||count((array)($r['metricValues']??[]))!==3)return null;$rows[]=['date'=>$date,'sessions'=>(int)($r['metricValues'][0]['value']??0),'users'=>(int)($r['metricValues'][1]['value']??0),'views'=>(int)($r['metricValues'][2]['value']??0)];}else{$date=$r['keys'][0]??'';if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date))return null;$rows[]=['date'=>$date,'clicks'=>(int)($r['clicks']??0),'impressions'=>(int)($r['impressions']??0),'ctr'=>(float)($r['ctr']??0),'position'=>(float)($r['position']??0)];}}return ['as_of'=>gmdate('c'),'rows'=>$rows];}
function crma_rzp_test_credentials(){if(!current_user_can('manage_options'))return false;$id=get_option('crma_rzp_id','');$secret=crma_decrypt((string)get_option('crma_rzp_secret',''));if(!is_string($id)||!preg_match('/^rzp_test_[A-Za-z0-9]+$/D',$id)||$secret==='')return false;$r=wp_safe_remote_get('https://api.razorpay.com/v1/orders?count=1',['headers'=>['Authorization'=>'Basic '.base64_encode($id.':'.$secret)],'timeout'=>15,'redirection'=>0,'limit_response_size'=>100000]);if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return false;$d=json_decode(wp_remote_retrieve_body($r),true);return is_array($d)&&($d['entity']??'')==='collection'&&is_array($d['items']??null);}
// Accept Drive sharing URLs with resource keys without ever requesting the pasted URL.
function crma1212_drive_link($input){
    if(!is_string($input)||strlen($input)>2000)return null;
    $input=trim($input);$idPattern='/^[A-Za-z0-9_-]{10,200}$/D';$keyPattern='/^[A-Za-z0-9_-]{1,200}$/D';
    if(preg_match($idPattern,$input))return ['id'=>$input,'key'=>'','kind'=>''];
    $u=wp_parse_url($input);
    if(!is_array($u)||($u['scheme']??'')!=='https'||!in_array($u['host']??'',['drive.google.com','docs.google.com'],true)||isset($u['user'])||isset($u['pass'])||isset($u['port']))return null;
    parse_str($u['query']??'',$q);$path=$u['path']??'';
    $kind='';$id='';
    if(preg_match('~/(?:d|folders)/([A-Za-z0-9_-]{10,200})(?:/|$)~D',$path,$m))$id=$m[1];
    elseif(is_string($q['id']??null))$id=$q['id'];
    if(!preg_match($idPattern,$id))return null;
    if(strpos($path,'/folders/')!==false)$kind='folder';
    elseif(($u['host']??'')==='docs.google.com'){
        if(strpos($path,'/document/')===0)$kind='document';
        elseif(strpos($path,'/spreadsheets/')===0)$kind='spreadsheet';
    }
    $key=$q['resourcekey']??'';if(!is_string($key)||($key!==''&&!preg_match($keyPattern,$key)))return null;
    return ['id'=>$id,'key'=>$key,'kind'=>$kind];
}
function crma_drive_id($input){$l=crma1212_drive_link($input);return $l['id']??null;}
function crma1212_source_notice($message,$id=0){
    set_transient('crma1212_notice_'.get_current_user_id(),['message'=>$message,'id'=>(int)$id],120);
}
function crma_drive_get($path,$token,$cap,$resource='',$id=''){
    $headers=['Authorization'=>'Bearer '.$token];
    if($resource!==''&&preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$resource)&&preg_match('/^[A-Za-z0-9_-]{10,200}$/D',$id))$headers['X-Goog-Drive-Resource-Keys']=$id.'/'.$resource;
    $r=wp_safe_remote_get('https://www.googleapis.com/drive/v3/'.$path,['headers'=>$headers,'timeout'=>20,'redirection'=>0,'limit_response_size'=>$cap+1]);
    if(is_wp_error($r)){$GLOBALS['crma1212_drive_status']=0;return null;}
    $GLOBALS['crma1212_drive_status']=wp_remote_retrieve_response_code($r);
    if($GLOBALS['crma1212_drive_status']!==200)return null;
    $body=wp_remote_retrieve_body($r);if(!is_string($body)||strlen($body)>$cap){$GLOBALS['crma1212_drive_status']=413;return null;}return $body;
}
function crma1212_drive_error(){
    $code=$GLOBALS['crma1212_drive_status']??0;
    $messages=[401=>'Google rejected the saved credentials. Reconnect Google in Integrations.',403=>'Drive access denied. Enable Google Drive API and share the file/folder with the saved service-account email as Viewer; check download restrictions.',404=>'Drive item not found or not shared with the saved service account. Copy the complete sharing link, including its resource key.',413=>'The source exceeds the 2 MB import limit. Split it into smaller documents.',429=>'Google rate limit reached. Retry later.'];
    crma1212_source_notice($messages[$code]??('Drive request failed'.($code?' (HTTP '.(int)$code.')':'').'. Check your host connection and retry.'));
    return false;
}
// Anonymous link access: no API key, account, cookies or Authorization header.
function crma1213_public_host($url){
    if(!is_string($url)||strlen($url)>8192)return false;
    $u=wp_parse_url($url);
    if(!is_array($u)||($u['scheme']??'')!=='https'||isset($u['user'])||isset($u['pass'])||isset($u['port']))return false;
    $host=strtolower($u['host']??'');
    return in_array($host,['drive.google.com','docs.google.com','drive.usercontent.google.com'],true)||preg_match('/^(?:[a-z0-9-]+\.)*googleusercontent\.com$/D',$host);
}
function crma1213_public_get($url,$cap){
    $start=microtime(true);
    for($i=0;$i<=3;$i++){
        if(!crma1213_public_host($url)||microtime(true)-$start>=20)return null;
        $r=wp_safe_remote_get($url,['timeout'=>max(1,min(12,20-(int)(microtime(true)-$start))),'redirection'=>0,'limit_response_size'=>$cap+1,'headers'=>['Accept'=>'*/*'],'cookies'=>[]]);
        if(is_wp_error($r))return null;
        $code=wp_remote_retrieve_response_code($r);
        if(in_array($code,[301,302,303,307,308],true)){
            $url=wp_remote_retrieve_header($r,'location');
            // Absolute HTTPS redirects to allowlisted Google content hosts only.
            continue;
        }
        if($code!==200)return null;
        $body=wp_remote_retrieve_body($r);
        if(!is_string($body)||strlen($body)>$cap||$body==='')return null;
        $type=wp_remote_retrieve_header($r,'content-type');$disp=wp_remote_retrieve_header($r,'content-disposition');
        return ['body'=>$body,'type'=>is_string($type)?strtolower(trim(explode(';',$type)[0])):'','disposition'=>is_string($disp)?$disp:''];
    }return null;
}
function crma1213_public_url($link){
    $id=rawurlencode($link['id']);$suffix=$link['key']!==''?'&resourcekey='.rawurlencode($link['key']):'';
    if($link['kind']==='document')return 'https://docs.google.com/document/d/'.$id.'/export?format=txt'.$suffix;
    if($link['kind']==='spreadsheet')return 'https://docs.google.com/spreadsheets/d/'.$id.'/export?format=xlsx'.$suffix;
    if($link['kind']==='folder')return 'https://drive.google.com/embeddedfolderview?id='.$id.$suffix;
    return 'https://drive.usercontent.google.com/download?id='.$id.'&export=download'.$suffix;
}
function crma1213_public_filename($disposition){
    $name='';
    if(preg_match("/filename\*=UTF-8''([^;]+)/i",$disposition,$m))$name=rawurldecode(trim($m[1]));
    elseif(preg_match('/filename\s*=\s*(?:"([^"]+)"|([^;]+))/i',$disposition,$m))$name=trim($m[1]!==''?$m[1]:($m[2]??''));
    return sanitize_file_name($name);
}
function crma1213_public_payload($link,$reply,$category){
    $raw=$reply['body'];$type=$reply['type'];$name=crma1213_public_filename($reply['disposition']);
    // Never turn login pages, confirmation prompts, JSON errors or HTML into knowledge.
    if(in_array($type,['text/html','application/xhtml+xml','application/xml','text/xml'],true)||preg_match('/^\s*(?:\xEF\xBB\xBF)?\s*(?:<!doctype\s+html|<html\b|<head\b|<body\b|<script\b)/i',substr($raw,0,1024)))return null;
    if($link['kind']==='document'){$ext='txt';if($type!=='text/plain'&&$type!=='application/octet-stream')return null;}
    elseif($link['kind']==='spreadsheet'){$ext='xlsx';if(substr($raw,0,4)!=="PK\x03\x04")return null;}
    else{
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        $types=['application/pdf'=>'pdf','text/plain'=>'txt','text/markdown'=>'md','text/csv'=>'csv','text/tab-separated-values'=>'tsv','application/vnd.openxmlformats-officedocument.presentationml.presentation'=>'pptx','application/vnd.oasis.opendocument.text'=>'odt','application/vnd.oasis.opendocument.spreadsheet'=>'ods','application/json'=>'json','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>'xlsx'];
        if($ext===''&&isset($types[$type]))$ext=$types[$type];
        if(!in_array($ext,crma1214_file_types(),true))return null;
        if(!isset($types[$type])&&$type!=='application/octet-stream')return null;
    }
    if($ext==='pdf'&&substr($raw,0,5)!=='%PDF-')return null;
    if(in_array($ext,['xlsx','docx','pptx','odt','ods'],true)&&substr($raw,0,4)!=="PK\x03\x04")return null;
    if($name===''||strtolower(pathinfo($name,PATHINFO_EXTENSION))!==$ext)$name=($name!==''?$name:'Drive-'.substr($link['id'],0,12)).'.'.$ext;
    try{$text=crma116_extract($raw,$ext);}catch(Throwable $e){return null;}
    return ['format'=>'crma-document-v1','name'=>$name,'extension'=>$ext,'original'=>base64_encode($raw),'text'=>$text,'category'=>crma_doc_category($category),'source'=>'google_drive','source_id'=>$link['id'],'resource_key'=>$link['key'],'drive_mode'=>'public','drive_kind'=>$link['kind'],'modified'=>'sha256:'.hash('sha256',$raw)];
}
function crma1213_public_folder_links($html,$parent){
    if(!class_exists('DOMDocument'))return [];
    $dom=new DOMDocument();if(!@$dom->loadHTML($html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING))return [];
    $items=[];foreach($dom->getElementsByTagName('a') as $a){
        $href=$a->getAttribute('href');
        if(strpos($href,'/drive/')===0||strpos($href,'/file/')===0||strpos($href,'/open?')===0)$href='https://drive.google.com'.$href;
        if(!preg_match('~^https://(?:drive\.google\.com/(?:drive/(?:u/[0-9]+/)?folders/|file/d/|open\?)|docs\.google\.com/(?:document|spreadsheets)/)~',$href))continue;
        $link=crma1212_drive_link($href);
        if(!$link||$link['id']===$parent||isset($items[$link['id']]))continue;
        $label=sanitize_text_field(trim($a->textContent));if($label==='')$label=sanitize_text_field($a->getAttribute('aria-label'));
        if(crma1214_metadata($label))continue;
        $items[$link['id']]=['id'=>$link['id'],'name'=>$label!==''?substr($label,0,200):'Drive item '.substr($link['id'],0,12),'folder'=>$link['kind']==='folder','key'=>$link['key'],'kind'=>$link['kind']];
        if(count($items)>=30)break;
    }return array_values($items);
}
function crma1213_link_for($id,$key='',$kind=''){
    $id=rawurlencode($id);$suffix=$key!==''?'?resourcekey='.rawurlencode($key):'';
    if($kind==='folder')return 'https://drive.google.com/drive/folders/'.$id.$suffix;
    if($kind==='document')return 'https://docs.google.com/document/d/'.$id.'/edit'.$suffix;
    if($kind==='spreadsheet')return 'https://docs.google.com/spreadsheets/d/'.$id.'/edit'.$suffix;
    return 'https://drive.google.com/open?id='.$id.($key!==''?'&resourcekey='.rawurlencode($key):'');
}
function crma1213_public_import($link,$category,$replace_id=0,$revision=''){
    if(!current_user_can('manage_options'))return false;
    $r=crma1213_public_get(crma1213_public_url($link),2000000);
    if(!$r){crma1212_source_notice('Could not open the shared link. Set General access to Anyone with the link → Viewer and allow downloads. Confirm it opens in a signed-out browser; files must be under 2 MB. Restricted files require authenticated access.');return false;}
    if($link['kind']==='folder'){
        if($replace_id)return false;
        $items=crma1213_public_folder_links($r['body'],$link['id']);
        if(!$items){crma1212_source_notice('Google did not return a readable public folder listing. Paste individual file sharing links instead. No API key is needed for those public downloads.');return false;}
        set_transient('crma_drive_folder_'.get_current_user_id(),crma_encrypt(wp_json_encode(['id'=>$link['id'],'name'=>'Shared Drive folder','category'=>crma_doc_category($category),'files'=>$items,'next'=>'','key'=>$link['key'],'mode'=>'public'])),900);
        crma1212_source_notice('Public folder opened. Select files below to import. Up to 30 visible links are listed; paste other file links individually.');return true;
    }
    $payload=crma1213_public_payload($link,$r,$category);
    if(!$payload){crma1212_source_notice('Google did not return a supported downloadable document. Check download permission, use the original Docs/Sheets sharing URL, or paste an individual PDF, CSV, TXT, DOCX or XLSX link. No sign-in or confirmation page was imported.');return false;}
    return crma1212_store_drive($payload,$replace_id,$revision);
}
function crma_drive_import($input,$category,$offset=0,$replace_id=0,$revision='',$mode='auto'){
    if(!current_user_can('manage_options'))return false;
    $link=crma1212_drive_link($input);if(!$link){crma1212_source_notice('Invalid Drive link. Paste the complete Google Drive or Docs sharing URL, or file ID.');return false;}
    $id=$link['id'];$key=$link['key'];
    if($mode==='public'||($mode==='auto'&&!get_option('crma_google_key','')))return crma1213_public_import($link,$category,$replace_id,$revision);
    $token=crma_google_token('https://www.googleapis.com/auth/drive.readonly');
    if(!$token){crma1212_source_notice('Google Drive is not connected or its credentials were rejected. Open Integrations → Google, save a service-account JSON and enable Drive API. Share the source with that account as Viewer.');return false;}
    $base='files/'.rawurlencode($id);
    $raw=crma_drive_get($base.'?supportsAllDrives=true&fields=id,name,mimeType,size,modifiedTime,trashed,resourceKey',$token,20000,$key,$id);
    if($raw===null)return crma1212_drive_error();
    $m=json_decode($raw,true);
    if(!is_array($m)||($m['id']??null)!==$id||!empty($m['trashed'])||!is_string($m['name']??null)||!is_string($m['modifiedTime']??null)){crma1212_source_notice('Google returned invalid or deleted file metadata.');return false;}
    if($key===''&&is_string($m['resourceKey']??null)&&preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$m['resourceKey']))$key=$m['resourceKey'];
    $name=sanitize_file_name($m['name']);$mime=$m['mimeType']??'';
    if($mime==='application/vnd.google-apps.folder'){
        if($replace_id)return false;
        $ok=crma116_drive_folder($id,$name,$category,$token,'',$key);if(!$ok)return crma1212_drive_error();return true;
    }
    $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
    if($mime==='application/vnd.google-apps.document'){$ext='txt';$name.='.txt';$path=$base.'/export?mimeType=text%2Fplain';}
    elseif($mime==='application/vnd.google-apps.spreadsheet'){$ext='xlsx';$name.='.xlsx';$path=$base.'/export?mimeType='.rawurlencode('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');}
    else{if(strpos((string)$mime,'application/vnd.google-apps.')===0||!in_array($ext,crma1214_file_types(),true)){crma1212_source_notice('Unsupported source format. Use Google Docs, Sheets, TXT, MD, CSV, TSV, JSON, PDF, DOCX, XLSX, PPTX, ODT or ODS.');return false;}if(isset($m['size'])&&(int)$m['size']>2000000){crma1212_source_notice('File exceeds the 2 MB limit. Split or compress it before importing.');return false;}$path=$base.'?alt=media&supportsAllDrives=true';}
    $raw=crma_drive_get($path,$token,2000000,$key,$id);if($raw===null)return crma1212_drive_error();
    if($raw===''){crma1212_source_notice('The source is empty.');return false;}
    try{$text=crma116_extract($raw,$ext);}catch(Throwable $e){crma1212_source_notice('File downloaded but text extraction failed. Check its format or upload extracted text manually.');return false;}
    $payload=['format'=>'crma-document-v1','name'=>$name,'extension'=>$ext,'original'=>base64_encode($raw),'text'=>$text,'category'=>crma_doc_category($category),'source'=>'google_drive','source_id'=>$id,'resource_key'=>$key,'modified'=>$m['modifiedTime']];
    return crma1212_store_drive($payload,$replace_id,$revision);
}
function crma1212_store_drive($payload,$replace_id=0,$revision=''){
    if(!current_user_can('manage_options'))return false;
    global $wpdb;$table=crma_table('documents');$id=$payload['source_id'];
    if($replace_id){
        $row=$wpdb->get_row($wpdb->prepare("SELECT id,title,body FROM $table WHERE id=%d",$replace_id));
        if(!$row||!hash_equals(hash('sha256',$row->body),$revision)){crma1212_source_notice('Document changed. Reopen it before syncing.');return false;}
        $old=crma_doc_decode(crma_decrypt($row->body));
        if(($old['source']??'')!=='google_drive'||($old['source_id']??'')!==$id)return false;
        if(($old['modified']??'')===$payload['modified']&&($old['original']??'')===$payload['original']){crma1212_source_notice('Drive file is already current. Existing edits and approval were retained.',$replace_id);return true;}
        $payload['category']=crma_doc_category($old['category']??'other');
        $ok=$wpdb->update($table,['body'=>crma_encrypt(wp_json_encode($payload))],['id'=>$replace_id,'body'=>$row->body])===1;
        $doc_id=$replace_id;
    }else{
        $title=sanitize_text_field(substr($payload['name'],0,150)).' [Drive '.substr(hash('sha256',$id.$payload['modified']),0,12).']';
        $doc_id=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE title=%s LIMIT 1",$title));
        if($doc_id){crma1212_source_notice('This Drive revision is already imported. Open it to review or edit.',$doc_id);return true;}
        $ok=(bool)$wpdb->insert($table,['title'=>$title,'body'=>crma_encrypt(wp_json_encode($payload)),'created'=>time()]);$doc_id=(int)$wpdb->insert_id;
    }
    if(!$ok){crma1212_source_notice('Could not save the document. No existing approval was changed.');return false;}
    crma122_revoke_document($doc_id);crma122_revoke_drive_versions($id,$doc_id);
    crma1212_source_notice($payload['text']!==''?'Drive file saved. Review the extracted text and save for AI use.':'File saved, but no text was extracted. Paste readable text or enable the available PDF/Office parser.',$doc_id);
    return true;
}
function crma1212_refresh_drive($doc_id,$revision){
    if(!current_user_can('manage_options'))return false;
    global $wpdb;$row=$wpdb->get_row($wpdb->prepare('SELECT body FROM '.crma_table('documents').' WHERE id=%d',$doc_id));
    if(!$row||!hash_equals(hash('sha256',$row->body),$revision))return false;
    $d=crma_doc_decode(crma_decrypt($row->body));if(($d['source']??'')!=='google_drive')return false;
    $link=crma1213_link_for($d['source_id']??'',$d['resource_key']??'',$d['drive_kind']??'');
    return crma_drive_import($link,$d['category']??'other',0,$doc_id,$revision,$d['drive_mode']??'auto');
}
function crma_sources_ui(){echo '<h2>Existing WordPress integrations</h2><p>Detection does not prove that a service is connected. CRM Agent never copies another plugin’s API keys or changes its settings.</p>';$names=crma_detected_plugins();if(!$names)echo '<p>No supported active plugins detected.</p>';foreach($names as $name){$status='Detected only';if(in_array($name,['WP Mail SMTP','FluentSMTP'],true))$status='WordPress mail reuse available; verify delivery';if($name==='Site Kit by Google')$status='Attempt permission-checked reporting below';if($name==='Elementor')$status='Native widgets and global colour discovery';echo '<p><strong>'.esc_html($name).'</strong> — '.esc_html($status).'</p>';}
if(in_array('Site Kit by Google',$names,true)){echo '<h3>Site Kit read-only reports</h3><p>Uses your current WordPress account and Site Kit permissions. If unavailable, configure a direct Google service account instead. No token extraction or duplicate tracking.</p>';foreach(['ga4'=>'GA4','gsc'=>'Search Console'] as $k=>$label){crma_form('sitekit_'.$k);crma_end('Fetch '.$label.' from Site Kit');$cache=get_transient('crma_sitekit_'.$k.'_'.get_current_user_id());if(is_array($cache)&&isset($cache['rows'])){delete_transient('crma_sitekit_'.$k.'_'.get_current_user_id());crma_rows('events',$k==='ga4'?['date'=>'Date','sessions'=>'Sessions','users'=>'Active users','views'=>'Views']:['date'=>'Date','clicks'=>'Clicks','impressions'=>'Impressions','ctr'=>'CTR ratio','position'=>'Position'],$cache['rows']);}}}}
function crma116_drive_folder($id,$name,$category,$token,$page='',$key=''){if(!current_user_can('manage_options')||!preg_match('/^[A-Za-z0-9_-]{10,200}$/D',$id))return false;$args=['q'=>"'$id' in parents and trashed = false",'fields'=>'nextPageToken,files(id,name,mimeType,size,modifiedTime,resourceKey)','pageSize'=>30,'supportsAllDrives'=>'true','includeItemsFromAllDrives'=>'true'];if($page!=='')$args['pageToken']=$page;$raw=crma_drive_get('files?'.http_build_query($args,'','&',PHP_QUERY_RFC3986),$token,100000,$key,$id);if($raw===null)return false;$d=json_decode($raw,true);if(!is_array($d['files']??null))return false;$files=[];foreach(array_slice($d['files'],0,30) as $f){if(!is_array($f)||!is_string($f['id']??null)||!preg_match('/^[A-Za-z0-9_-]{10,200}$/D',$f['id'])||!is_string($f['name']??null))continue;$mime=$f['mimeType']??'';$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));$folder=$mime==='application/vnd.google-apps.folder';$allowed=$folder||in_array($mime,['application/vnd.google-apps.document','application/vnd.google-apps.spreadsheet'],true)||(strpos((string)$mime,'application/vnd.google-apps.')!==0&&in_array($ext,crma1214_file_types(),true)&&(!isset($f['size'])||(int)$f['size']<=2000000));if($allowed&&!crma1214_metadata($f['name']))$files[]=['id'=>$f['id'],'name'=>sanitize_text_field($f['name']),'folder'=>$folder,'key'=>is_string($f['resourceKey']??null)?$f['resourceKey']:''];}$next=$d['nextPageToken']??'';if(!is_string($next)||strlen($next)>2000)$next='';set_transient('crma_drive_folder_'.get_current_user_id(),crma_encrypt(wp_json_encode(['id'=>$id,'name'=>$name,'category'=>crma_doc_category($category),'files'=>$files,'next'=>$next,'key'=>$key])),900);return true;}
function crma116_drive_preview(){ $r=get_transient('crma_drive_folder_'.get_current_user_id());return is_string($r)?(json_decode(crma_decrypt($r),true)?:[]):[]; }
function crma116_drive_next(){if(!current_user_can('manage_options'))return false;$p=crma116_drive_preview();if(empty($p['next']))return false;$token=crma_google_token('https://www.googleapis.com/auth/drive.readonly');return $token?crma116_drive_folder($p['id'],$p['name'],$p['category'],$token,$p['next'],$p['key']??''):false;}
function crma_drive_ui(){
    echo '<h2>Import from Google Drive</h2><p>Paste a sharing link — no Drive API key needed. In Google Drive choose Share → General access → Anyone with the link → Viewer and allow downloads. Share only business knowledge intended for customers, never confidential files. Imports remain private in CRM until approved.</p>';
    crma_form('drive_import');crma_field('drive_file','Google Drive file or folder sharing link');crma_category_field();
    echo '<p><label>Access method <select name="drive_mode"><option value="public">Public sharing link (no key)</option><option value="authenticated">Private Drive (connected account)</option></select></label></p>';
    crma_end('Open / import link');
    echo '<p>Google Docs, Sheets and supported downloadable files up to 2 MB. Public folder browsing is best-effort; if Google does not expose file links, paste individual sharing links. <a href="'.crma_workspace_url('ai',['integration'=>'google']).'">Optional private Drive setup</a>.</p>';
    crma1214_drive_job_ui();crma14_sync_ui();
    $preview=crma116_drive_preview();if(!empty($preview)){
        echo '<h3>Folder: '.esc_html($preview['name']).'</h3><p>Choose a file or subfolder. Preview expires after 15 minutes.</p>';
        foreach($preview['files'] as $f){
            crma_form('drive_import');
            $kind=$f['kind']??($f['folder']?'folder':'');
            $link=crma1213_link_for($f['id'],$f['key']??'',$kind);
            echo '<input type="hidden" name="drive_file" value="'.esc_attr($link).'"><input type="hidden" name="category" value="'.esc_attr($preview['category']).'"><input type="hidden" name="drive_mode" value="'.esc_attr($preview['mode']??'authenticated').'"><strong>'.esc_html($f['name']).'</strong>';
            crma_end($f['folder']?'Open folder':'Import reference');
        }
        if(!$preview['files'])echo '<p>No supported files on this page.</p>';
        if(!empty($preview['next'])){crma_form('drive_next');crma_end('Next folder page');}
    }
    echo '<p>Open an imported document and use Refresh from Drive to update it. Review and approve changed content before AI uses it.</p>';
}

function crma_setup_guide($panel){
 $guides=[
 'existing'=>['Start with existing connections','Scan the active plugins below. Try Site Kit reports before configuring Google manually. WordPress mail is the default for OTP; no extra SMTP account is required.','Google setup','google'],
 'ai'=>['Connect an AI provider','The native knowledge engine works without an AI key or model and is the default. Optional providers can be explicitly reactivated. For conversational AI, create a provider key, enter a supported model ID, save, test and activate the provider. Enable external matching only after updating your privacy notice.','OpenAI API keys','https://platform.openai.com/api-keys'],
 'payment'=>['Connect Razorpay safely','Open Razorpay in Test Mode, generate test API keys, save and test credentials. Add the webhook URL and secret below. Keep checkout disabled until staging verification.','Razorpay dashboard','https://dashboard.razorpay.com/'],
 'smtp'=>['Reuse your existing email setup','WordPress mail is used automatically unless CRM-specific SMTP is saved. Send a test email first and confirm receipt. Only enter SMTP details if needed.','WordPress mail settings','smtp'],
 'google'=>['Connect Google services','Public Drive links require no account setup; use Knowledge centre → Google Drive. For private files or analytics, if Site Kit is already configured, try Existing connections first. Otherwise enable Analytics Data API, Search Console API and Drive API in Google Cloud, create a service account, upload its JSON and grant Viewer/read access to the desired properties and files. Save, then fetch reports.','Google Cloud console','https://console.cloud.google.com/']];
 if(!isset($guides[$panel]))return;
 [$title,$body,$label,$target]=$guides[$panel];
 $url=strpos($target,'https://')===0?esc_url($target):crma_workspace_url('ai',['integration'=>$target]);
 echo '<section class="crma-card crma-setup-guide"><h2>'.esc_html($title).'</h2><p>'.esc_html($body).'</p><p><a class="button" href="'.$url.'">'.esc_html($label).'</a>';
 if($panel==='ai')echo ' <a class="button" href="https://console.anthropic.com/">Claude console</a> <a class="button" href="https://openrouter.ai/keys">OpenRouter free AI keys</a> <a class="button" href="https://aistudio.google.com/">Google AI Studio</a>';
 if($panel==='google')echo ' <a class="button" href="'.crma_workspace_url('knowledge',['knowledge_view'=>'drive']).'">Import Drive files</a>';
 echo '</p></section>';
}
