<?php
if(!defined('ABSPATH'))exit;
function crma_workspace_url($page,$extra=[]){return esc_url(add_query_arg(array_merge(['page'=>'crm-agent-'.$page],$extra),admin_url('admin.php')));}
add_action('admin_enqueue_scripts',function(){if(!current_user_can('manage_options'))return;$page=$_GET['page']??'';if(!is_string($page)||($page!=='crm-agent'&&!in_array($page,array_map(function($s){return 'crm-agent-'.$s;},array_merge(array_keys(crma_sections()),['config'])),true)))return;wp_enqueue_style('crma-workspace',plugins_url('assets/admin.css',__FILE__),[],CRMA_VERSION.'-'.filemtime(__DIR__.'/assets/admin.css'));wp_enqueue_script('crma-workspace',plugins_url('assets/admin.js',__FILE__),[],CRMA_VERSION.'-'.filemtime(__DIR__.'/assets/admin.js'),true);});
// One primary destination per work area. Keep every previous URL registered.
function crma_dashboard_groups(){
    return [
        'overview'=>['Overview','dashboard',['overview']],
        'customers'=>['Inbox','format-chat',['customers']],
        'knowledge'=>['Knowledge','book-alt',['knowledge','services','gaps']],
        'quotes'=>['Sales & projects','portfolio',['quotes','projects']],
        'analytics'=>['Analytics','chart-bar',['analytics']],
        'ai'=>['Settings','admin-generic',['ai','deployment','security']],
    ];
}
function crma_status_badge($tone,$label){
    $tone=in_array($tone,['good','warn','bad','neutral'],true)?$tone:'neutral';
    return '<span class="crma-status crma-status-'.esc_attr($tone).'"><span aria-hidden="true"></span>'.esc_html($label).'</span>';
}
function crma_dashboard_test($id,$configured){
    if(!$configured)return ['neutral','Not configured',''];
    $r=get_option('crma118_test_'.$id,[]);
    if(!is_array($r)||empty($r['at'])||($r['finger']??'')!==crma118_fingerprint($id))return ['warn','Saved · not tested',''];
    $time=gmdate('d M Y, H:i',(int)$r['at']).' UTC';
    return !empty($r['ok'])?['good',$id==='smtp'?'Mail accepted':'Test passed',$time]:['bad','Test failed',$time];
}
function crma_dashboard_connections($cfg){
    $state=crma122_chat_state($cfg);$id=$state['provider'];
    $ai=crma_dashboard_test($id,isset(crma118_external()[$id])&&crma118_secret($id)!=='');
    $runtime=get_option('crma123_last_attempt',[]);
    $live=is_array($runtime)&&($runtime['provider']??'')===$id&&($runtime['finger']??'')===crma118_fingerprint($id)&&!empty($runtime['at']);
    $aiLabel=$state['external_ai']?'Active · '.$ai[1]:($state['mode']==='activation_required'?'Activation required':'Forms only');
    $aiTone=$state['external_ai']?$ai[0]:($state['mode']==='activation_required'?'warn':'neutral');
    if($state['external_ai']&&$live&&($runtime['route']??'')!=='ai'){$aiTone='warn';$aiLabel='Active · last chat needs attention';}
    $smtp=get_option('crma_smtp',[]);$mail=crma_dashboard_test('smtp',(bool)$smtp);
    if(!$smtp){$mail=crma_dashboard_test('smtp',true);if($mail[1]==='Saved · not tested')$mail=['neutral','WordPress mail','Send a test to confirm delivery'];else $mail[1]='WordPress mail · '.$mail[1];}
    $google=crma118_secret('google')!=='';
    $ga=crma_dashboard_test('ga4',$google);$gsc=crma_dashboard_test('gsc',$google);
    $rzp=crma_dashboard_test('rzp',(bool)get_option('crma_rzp_id')&&crma118_secret('rzp')!=='');
    $watch=crma14_sync_read('crma14_sync_config');$job=crma14_sync_read('crma14_sync_state');
    $drive=['neutral','Link import available','Public links need no API key; imported files appear in Knowledge library'];
    if(!empty($watch['link'])){
       if(!empty($job['errors'])||!empty($job['scan_incomplete'])||!empty($job['manifest_limited'])||!empty($job['missing_files']))$drive=['warn','Sync has warnings','Review the Drive sync log'];
       elseif(($job['phase']??'')==='done')$drive=['good','Last scan completed','Review new or changed files'];
       elseif(in_array($job['phase']??'',['scan','import'],true))$drive=['warn','Sync in progress','Background scan or import'];
       else $drive=['warn','Link saved · awaiting scan','Check scheduled sync'];
    }
    $plugins=crma_detected_plugins();
    return [
        'ai'=>['AI provider',$state['label'],$aiTone,$aiLabel,$live?'Last live attempt: '.gmdate('d M Y, H:i',(int)$runtime['at']).' UTC':$ai[2],'ai',['integration'=>'ai']],
        'drive'=>['Google Drive','Knowledge sources',$drive[0],$drive[1],$drive[2],'knowledge',['knowledge_view'=>'drive']],
        'smtp'=>['Email & OTP','Verification and delivery',$mail[0],$mail[1],$mail[2],'ai',['integration'=>'smtp']],
        'ga4'=>['Google Analytics','Read-only reporting',$ga[0],$ga[1],$ga[2],'ai',['integration'=>'google']],
        'gsc'=>['Search Console','Read-only reporting',$gsc[0],$gsc[1],$gsc[2],'ai',['integration'=>'google']],
        'payment'=>['Razorpay','Sandbox only',$rzp[0],$rzp[1],$rzp[2],'ai',['integration'=>'payment']],
        'existing'=>['WordPress plugins',count($plugins).' supported plugins detected','neutral',$plugins?'Detected · not verified':'None detected','Detection never confirms access','ai',['integration'=>'existing']],
    ];
}
// Keep existing page slugs and POST destinations, while exposing one knowledge navigation.
function crma_knowledge_view(){
    $view=$_GET['knowledge_view']??'library';
    return is_string($view)&&in_array($view,['library','answers','website','drive'],true)?$view:'library';
}
function crma_knowledge_navigation($page){
    $active=$page==='services'?'library':($page==='gaps'?'gaps':crma_knowledge_view());
    $views=[
        'library'=>['Knowledge library','knowledge',[]],
        'answers'=>['Approved answers','knowledge',['knowledge_view'=>'answers']],
        'website'=>['Website import','knowledge',['knowledge_view'=>'website']],
        'drive'=>['Google Drive','knowledge',['knowledge_view'=>'drive']],
        'gaps'=>['Unanswered questions','gaps',[]],
    ];
    echo '<nav class="crma-subnav crma-knowledge-nav" aria-label="Knowledge sections">';
    foreach($views as $key=>$item)echo '<a '.($key===$active?'aria-current="page"':'').' href="'.crma_workspace_url($item[1],$item[2]).'">'.esc_html($item[0]).'</a>';
    echo '</nav>';
}
function crma_workspace_start($page){
    $labels=crma_sections();$groups=crma_dashboard_groups();$current='overview';
    foreach($groups as $slug=>$group)if(in_array($page,$group[2],true)){$current=$slug;break;}
    $head=['overview'=>'Your business at a glance','customers'=>'Review conversations and verified customers','knowledge'=>'Manage what the AI can use','services'=>'Manage approved services and prices','gaps'=>'Review questions the agent could not answer','quotes'=>'Manage quotations and test payments','projects'=>'Manage client projects','analytics'=>'Review conversation and marketing performance','ai'=>'Connect and test your services','deployment'=>'Customize and place your chat widget','security'=>'Protect data, manage updates and backups'];
    echo '<div class="wrap crma-workspace" style="'.esc_attr(crma_brand_css(crma_cfg())).'"><div class="crma-top"><a class="crma-brand" href="'.crma_workspace_url('overview').'"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span><div><strong>CRM Agent</strong><small>'.esc_html(crma124_site_title()).'</small></div></a><span class="crma-version">v'.esc_html(CRMA_VERSION).'</span></div><div class="crma-shell"><nav class="crma-nav" aria-label="CRM primary navigation">';
    foreach($groups as $slug=>$group)echo '<a '.($current===$slug?'aria-current="true"':'').' href="'.crma_workspace_url($slug).'"><span class="dashicons dashicons-'.esc_attr($group[1]).'" aria-hidden="true"></span>'.esc_html($group[0]).'</a>';
    echo '</nav><main class="crma-main"><header class="crma-pagehead"><h1>'.esc_html($page==='overview'?'Overview':($current==='knowledge'?'Knowledge centre':($labels[$page]??'Overview'))).'</h1><p>'.esc_html($current==='knowledge'?$head['knowledge']:($head[$page]??'')).'</p></header>';
    if($current==='knowledge'){crma_knowledge_navigation($page);}
    elseif(count($groups[$current][2])>1){
        $short=['quotes'=>'Quotations & payments','projects'=>'Projects','ai'=>'Connections','deployment'=>'Widget','security'=>'Security & updates'];
        echo '<nav class="crma-subnav crma-contextnav" aria-label="Work area sections">';
        foreach($groups[$current][2] as $slug)echo '<a '.($slug===$page?'aria-current="page"':'').' href="'.crma_workspace_url($slug).'">'.esc_html($short[$slug]).'</a>';
        echo '</nav>';
    }
}
function crma_workspace_end(){echo '</main></div></div>';}
function crma124_setup_status(){
    global $wpdb;
    $state=crma122_chat_state(crma_cfg());
    $approved=count(crma121_approved_documents());
    $faq=(int)$wpdb->get_var('SELECT COUNT(*) FROM '.crma_table('knowledge'));
    $services=(int)$wpdb->get_var('SELECT COUNT(*) FROM '.crma_table('services'));
    $enabled=get_option('crma_enabled','0')==='1';
    $items=[
        ['AI chat',$state['external_ai']?'Authorized':'Setup required',$state['external_ai']?'good':'warn','ai',['integration'=>'ai']],
        ['Business knowledge',($approved+$faq+$services)?($approved+$faq+$services).' approved sources':'Add approved sources',($approved+$faq+$services)?'good':'warn','knowledge',[]],
        ['Website widget',$enabled?'Enabled · placement not checked':'Disabled',$enabled?'good':'warn','deployment',[]],
        ['Privacy notice',get_privacy_policy_url()?'Page configured':'Page required',get_privacy_policy_url()?'good':'warn','ai',['integration'=>'ai']],
    ];
    echo '<section class="crma-card crma-readiness"><h2>Agent readiness</h2><div class="crma-readiness-grid">';
    foreach($items as $i)echo '<a href="'.crma_workspace_url($i[3],$i[4]).'"><strong>'.esc_html($i[0]).'</strong>'.crma_status_badge($i[2],$i[1]).'<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a>';
    echo '</div></section>';
}
function crma_overview(){
    global $wpdb;
    $metrics=['customers'=>['Verified customers','customers','groups'],'messages'=>['Messages','customers','format-chat'],'quotes'=>['Quotations','quotes','media-spreadsheet'],'projects'=>['Projects','projects','portfolio']];
    echo '<div class="crma-metrics">';
    foreach($metrics as $table=>$item)echo '<a class="crma-card crma-metric" href="'.crma_workspace_url($item[1]).'"><span class="dashicons dashicons-'.esc_attr($item[2]).'" aria-hidden="true"></span><span>'.esc_html($item[0]).'</span><strong>'.(int)$wpdb->get_var('SELECT COUNT(*) FROM '.crma_table($table)).'</strong></a>';
    echo '</div>';
    crma124_setup_status();
    echo '<section class="crma-card crma-connection-board"><div class="crma-cardhead"><h2>Connection health</h2><a class="button" href="'.crma_workspace_url('ai').'">Manage connections</a></div><div class="crma-connection-grid">';
    foreach(crma_dashboard_connections(crma_cfg()) as $c)echo '<a class="crma-connection-row" href="'.crma_workspace_url($c[5],$c[6]).'"><div><strong>'.esc_html($c[0]).'</strong><small>'.esc_html($c[1]).'</small></div><div>'.crma_status_badge($c[2],$c[3]).($c[4]!==''?'<small>'.esc_html($c[4]).'</small>':'').'</div><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a>';
    echo '</div></section><section class="crma-card crma-shortcuts"><h2>Quick actions</h2><div>';
    foreach([['customers','Open conversations',[]],['knowledge','Manage knowledge',[]],['deployment','Customize widget',[]],['knowledge','Import Drive files',['knowledge_view'=>'drive']]] as $a)echo '<a class="button" href="'.crma_workspace_url($a[0],$a[2]).'">'.esc_html($a[1]).'</a>';
    echo '</div></section>';
}
function crma_integration_screen($cfg){
    $cfg['provider']=crma_active_provider($cfg);
    $connections=crma_dashboard_connections($cfg);
    $views=['ai'=>['AI providers','ai'],'existing'=>['WordPress plugins','existing'],'smtp'=>['Email & OTP','smtp'],'google'=>['Google services','ga4'],'payment'=>['Razorpay','payment']];
    $v=$_GET['integration']??'ai';if(!is_string($v)||!isset($views[$v]))$v='ai';
    echo '<nav class="crma-integration-tabs" aria-label="Connection settings">';
    foreach($views as $key=>$info){
       $c=$connections[$info[1]];
       echo '<a '.($key===$v?'aria-current="page"':'').' href="'.crma_workspace_url('ai',['integration'=>$key]).'"><strong>'.esc_html($info[0]).'</strong>';
       if($key==='google'){echo crma_status_badge($c[2],'GA4: '.$c[3]).crma_status_badge($connections['gsc'][2],'Search Console: '.$connections['gsc'][3]);}
       else echo crma_status_badge($c[2],$c[3]);
       echo '</a>';
    }
    echo '</nav><section class="crma-card crma-panel" data-integration="'.esc_attr($v).'">';
    echo '<details class="crma-help"><summary>Setup guide &amp; provider links</summary>';crma_setup_guide($v);echo '</details>';
    if($v==='existing'){crma_sources_ui();}elseif($v==='ai'){crma118_ai_ui($cfg);}elseif($v==='payment'){crma118_other_ui('payment');echo '<h2>Razorpay test credentials</h2><p>Test-mode checkout only. Use test credentials and enable only on staging after verification. No live transactions are supported.</p>';crma_form('payment');crma_field('rzp_id','Test key ID',get_option('crma_rzp_id',''));crma_field('rzp_secret','Test key secret (blank retains existing)','','password');crma_field('webhook_secret','Test webhook secret (blank retains existing)','','password');echo '<p>Webhook: <code>'.esc_html(rest_url('crm-agent/v1/razorpay-webhook')).'</code>. Subscribe to payment.captured and order.paid in Razorpay test mode.</p>';echo '<p><label><input type="checkbox" name="test_checkout" '.checked(get_option('crma_test_checkout','0'),'1',false).'> Enable Razorpay sandbox checkout (test only)</label></p>';crma_end('Save Razorpay test settings');crma_form('rzp_test');crma_end('Test credentials without creating an order');}else{crma118_other_ui($v);crma_integrations_ui($v);}echo '</section>';}
function crma_doc_categories(){return ['business'=>'Business profile','pricing'=>'Services & pricing','faq'=>'FAQs','policies'=>'Policies & terms','portfolio'=>'Portfolio','website'=>'Website knowledge','workflow'=>'Project workflows','other'=>'Other documents'];}
function crma_doc_category($value){return is_string($value)&&isset(crma_doc_categories()[$value])?$value:'other';}
function crma_doc_decode($raw){$d=json_decode($raw,true);return is_array($d)&&($d['format']??'')==='crma-document-v1'?$d:['format'=>'crma-document-v1','text'=>$raw,'name'=>'','extension'=>'','original'=>''];}
function crma_store_documents(){global $wpdb;$f=$_FILES['docs']??null;$files=[];if(is_array($f)&&is_array($f['name']??null)){if(count($f['name'])>5)return false;$total=0;foreach($f['name'] as $i=>$name){$error=$f['error'][$i]??-1;if($error===UPLOAD_ERR_NO_FILE)continue;if(!is_string($name)||!is_string($f['tmp_name'][$i]??null)||$error!==UPLOAD_ERR_OK)return false;$size=$f['size'][$i]??-1;if(!is_int($size)||$size<0||($total+=$size)>6000000)return false;$files[]=['name'=>$name,'error'=>$error,'size'=>$size,'tmp_name'=>$f['tmp_name'][$i]??''];}}elseif(isset($_FILES['doc'])){$files[]=$_FILES['doc'];}if(!$files)$files=[null];$title=crma_post('title',200);$body=crma_post('body',262144);if(count($files)>1&&($title!==''||$body!==''))return false;$rows=[];foreach($files as $file){$d=crma_document_payload($title,$body,$file);if(!$d)return false;$payload=crma_doc_decode($d['payload']);$payload['category']=crma_doc_category(crma_post('category',40));$rows[]=['title'=>$d['title'],'body'=>crma_encrypt(wp_json_encode($payload)),'created'=>time()];}if($wpdb->query('START TRANSACTION')===false)return false;foreach($rows as $row){if(!$wpdb->insert(crma_table('documents'),$row)){$wpdb->query('ROLLBACK');return false;}}if($wpdb->query('COMMIT')===false){$wpdb->query('ROLLBACK');return false;}return true;}
function crma_category_field($selected='other'){echo '<p><label>Category<br><select name="category">';foreach(crma_doc_categories() as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($selected,$k,false).'>'.esc_html($v).'</option>';echo '</select></label></p>';}
// A single library combines document references and approved fixed-price records.
 // Separate record types and approval boundaries are retained; no data migration.
function crma_library_query($search,$kind,$offset){
    global $wpdb;
    $docs=crma_table('documents');$rates=crma_table('services');
    $where=$search!==''?$wpdb->prepare(' WHERE title LIKE %s','%'.$wpdb->esc_like($search).'%'):'';
    $parts=[];$count=0;
    if($kind!=='rate'){$parts[]="SELECT 'document' AS kind,id,title,created,0 AS price FROM $docs$where";$count+=(int)$wpdb->get_var("SELECT COUNT(*) FROM $docs$where");}
    if($kind!=='document'){$parts[]="SELECT 'rate' AS kind,id,title,0 AS created,price FROM $rates$where";$count+=(int)$wpdb->get_var("SELECT COUNT(*) FROM $rates$where");}
    $offset=min(intdiv(max(0,(int)$offset),10)*10,$count?intdiv($count-1,10)*10:0);
    $rows=$wpdb->get_results('SELECT * FROM ('.implode(' UNION ALL ',$parts).') AS crma_library ORDER BY title ASC, kind ASC, id DESC LIMIT 10 OFFSET '.$offset,ARRAY_A);
    return ['count'=>$count,'offset'=>$offset,'rows'=>$rows];
}
function crma_unified_library(){
    global $wpdb;
    $table=crma_table('documents');$cats=crma_doc_categories();
    $search=isset($_GET['q'])&&is_string($_GET['q'])?sanitize_text_field(substr(wp_unslash($_GET['q']),0,200)):'';
    $kind=$_GET['library_kind']??'all';if(!is_string($kind)||!in_array($kind,['all','document','rate'],true))$kind='all';
    $raw_offset=$_GET['offset']??'0';$offset=is_scalar($raw_offset)&&preg_match('/^\d{1,9}$/D',(string)$raw_offset)?min(1000000,(int)$raw_offset):0;
    $result=crma_library_query($search,$kind,$offset);$rows=$result['rows'];$count=$result['count'];$offset=$result['offset'];
    echo '<section class="crma-card" id="crma-library"><h2>Knowledge library</h2><p>Documents, pricing references and approved fixed-price services in one list.</p>';
    echo '<form class="crma-search" method="get"><input type="hidden" name="page" value="crm-agent-knowledge"><label>Search knowledge <input type="search" name="q" value="'.esc_attr($search).'"></label><label>Reference type <select name="library_kind">';
    foreach(['all'=>'All knowledge','document'=>'Documents & pricing files','rate'=>'Fixed-price services'] as $value=>$label)echo '<option value="'.esc_attr($value).'" '.selected($kind,$value,false).'>'.esc_html($label).'</option>';
    echo '</select></label><button class="button">Search</button><a href="'.crma_workspace_url('knowledge').'">Clear</a></form>';
    $rate_count=(int)$wpdb->get_var('SELECT COUNT(*) FROM '.crma_table('services'));
    if($rate_count>CRMA_CATALOGUE_AI_LIMIT)echo '<div class="notice notice-warning inline"><p>The AI searches the most recent '.(int)CRMA_CATALOGUE_AI_LIMIT.' fixed-price services. All saved rates remain available in the library and customer catalogue.</p></div>';
    if(!is_array($rows)){echo '<p>Unable to load the library. Try again.</p></section>';return;}
    echo '<p>'.(int)$count.' matching items · 10 per page</p>';
    crma_form('document_bulk_approve');echo '<p>Review documents before selecting them for AI use. Fixed-price services are already approved when saved; private pricing files are not automatically published.</p><div class="crma-table-scroll"><table class="widefat striped"><thead><tr><th>Use for AI</th><th>Reference</th><th>Category</th><th>Type / rate</th><th>Status</th><th>Action</th></tr></thead><tbody>';
    $has_docs=false;$approvals=get_option('crma121_approved_docs',[]);if(!is_array($approvals))$approvals=[];
    foreach($rows as $r){
        if($r['kind']==='rate'){
            echo '<tr><td>—</td><td><strong>'.esc_html($r['title']).'</strong><br><small>Service #'.(int)$r['id'].'</small></td><td>Services &amp; pricing</td><td>'.esc_html('INR '.number_format((int)$r['price']/100,2)).'</td><td>'.crma_status_badge('good','Fixed price approved').'</td><td><a class="button" href="'.crma_workspace_url('knowledge',['service_id'=>(int)$r['id']]).'#crma-service-policy">View / remove</a></td></tr>';continue;
        }
        $raw=$wpdb->get_var($wpdb->prepare('SELECT body FROM '.$table.' WHERE id=%d',(int)$r['id']));
        $d=crma_doc_decode(crma_decrypt((string)$raw));$revision=hash('sha256',(string)$raw);$has_text=!empty($d['text']);
        if($has_text)$has_docs=true;
        echo '<tr><td>'.($has_text?'<label><input type="checkbox" name="refs[]" value="'.(int)$r['id'].':'.esc_attr($revision).'"> Select</label>':'—').'</td><td><strong>'.esc_html($r['title']).'</strong><br><small>'.esc_html(gmdate('Y-m-d',(int)$r['created'])).'</small></td><td>'.esc_html($cats[crma_doc_category($d['category']??'other')]).'</td><td>'.esc_html(strtoupper(($d['extension']??'')?:'text')).'<br><small>'.esc_html(($d['source']??'')==='google_drive'?'Google Drive':'Local file / text').'</small></td><td>'.($has_text?(($approvals[$r['id']]??'')===$revision?crma_status_badge('good','AI approved'):crma_status_badge('warn','Review required')):crma_status_badge('bad','Text required')).'</td><td><a class="button" href="'.crma_workspace_url('knowledge',['doc_id'=>(int)$r['id']]).'#crma-document">Edit / manage</a></td></tr>';
    }
    if(!$rows)echo '<tr><td colspan="6">No knowledge found.</td></tr>';
    echo '</tbody></table></div>';
    if($has_docs){echo '<p><label><input type="checkbox" name="reviewed" required> I reviewed the selected extracted text and approve it for customers and the configured AI provider.</label></p>';crma_end('Approve selected references');}else echo '</form>';
    echo '<div class="crma-pager">';
    if($offset>0)echo '<a class="button" href="'.crma_workspace_url('knowledge',['q'=>$search,'library_kind'=>$kind,'offset'=>max(0,$offset-10)]).'">Previous</a>';
    if($offset+10<$count)echo '<a class="button" href="'.crma_workspace_url('knowledge',['q'=>$search,'library_kind'=>$kind,'offset'=>$offset+10]).'">Next</a>';
    echo '</div></section>';
}
function crma_knowledge_screen($legacy=false){global $wpdb;$table=crma_table('documents');$cats=crma_doc_categories();$view=$legacy?'library':crma_knowledge_view();if($view==='drive'){echo '<section class="crma-card">';crma_drive_ui();echo '</section>';return;}if($view==='answers'){echo '<section class="crma-card"><h2>Approved business answers</h2><p>The chatbot retrieves relevant approved answers and approved service catalogue entries. Private references must be reviewed and published first.</p>';crma_form('faq');crma_area('question','Customer question');crma_area('answer','Approved answer (plain text)');crma_end('Add approved answer');$rows=$wpdb->get_results('SELECT * FROM '.crma_table('knowledge').' ORDER BY id DESC LIMIT 100',ARRAY_A);foreach($rows as $r){echo '<details><summary>'.esc_html($r['question']).'</summary>';crma_form('edit_faq');echo '<input type="hidden" name="id" value="'.(int)$r['id'].'">';crma_area('question','Customer question',$r['question']);crma_area('answer','Approved answer',$r['answer']);crma_end('Save answer changes');crma_form('delete_faq');echo '<input type="hidden" name="id" value="'.(int)$r['id'].'">';crma_end('Remove answer');echo '</details>';}crma_csv_ui('faq');echo '</section>';return;}if($view==='website'){echo '<section class="crma-card"><h2>Read-only website import</h2><p>Import published, non-password-protected page or post text as private reference. Elementor-rendered text may require manual extraction.</p>';crma_form('website_page');crma_field('post_id','Published post/page ID','','number');crma_end('Import published content');echo '</section>';return;}
$id=absint($_GET['doc_id']??0);if($id){crma1212_document_editor($id);return;}
$approvedCount=count(crma121_approved_documents());echo '<p class="crma-section-intro">'.crma_status_badge($approvedCount?'good':'warn',$approvedCount.' documents approved for AI').' <span>Open a file to edit or approve its extracted text.</span></p>';
echo '<details class="crma-card crma-expand" '.(($_GET['knowledge_panel']??'')==='upload'?'open':'').'><summary><span class="dashicons dashicons-upload" aria-hidden="true"></span>Add knowledge or pricing</summary>';echo '<section class="crma-card"><h2>Add private references</h2><p>Upload up to five files, 2 MB each and 6 MB combined. For multiple files, leave title and pasted text blank. PDF text extraction is optional (server capability and setting); Office text extraction requires DOM. Scans can use local OCR in the document editor if available; otherwise paste text. Review extracted text and approve each document for AI knowledge, or publish approved answers and pricing rows.</p>';crma_form('document');crma_category_field();echo '<label class="crma-drop"><span class="dashicons dashicons-upload"></span><strong>Choose files or drag and drop</strong><span>TXT · MD · CSV · TSV · JSON · PDF · DOCX · XLSX · PPTX · ODT · ODS</span><input type="file" name="docs[]" multiple accept=".txt,.md,.csv,.tsv,.json,.pdf,.docx,.xlsx,.pptx,.odt,.ods"><span class="crma-file-list" aria-live="polite"></span></label>';crma_field('title','Optional title (single file or pasted text)');crma_area('body','Optional reference text');crma_end('Store private references');echo '</section>';crma116_zip_ui();
crma_fixed_price_add_ui();echo '</details>';
crma_unified_library();
crma_fixed_price_policy_ui(crma_cfg());
echo '<details class="crma-card crma-expand" '.(($_GET['knowledge_panel']??'')==='diagnostics'?'open':'').'><summary><span class="dashicons dashicons-admin-tools" aria-hidden="true"></span>Knowledge diagnostics &amp; advanced settings</summary>';
crma116_import_settings_ui();crma1214_timing_ui();crma1214_test_knowledge_ui();crma14_embedding_ui();crma14_eval_ui();$evidence=get_option('crma1212_last_evidence',[]);if(is_array($evidence)&&!empty($evidence['at'])){echo '<section class="crma-card"><h2>Last successful AI reply</h2><p>'.esc_html(gmdate('Y-m-d H:i',(int)$evidence['at'])).' UTC · '.(int)($evidence['approved_documents']??0).' approved documents available at that time.</p><p>Model-cited source IDs: '.esc_html(implode(', ',(array)($evidence['source_ids']??[]))?:'None (e.g. greeting or clarification)').'</p><p>Document IDs are shown with passage numbers (d = document, p = passage). This records model citations, not independent proof of accuracy.</p>';foreach((array)($evidence['source_ids']??[]) as $sid)if(is_string($sid)&&preg_match('/^d([0-9]+)p[0-9]+$/D',$sid,$m))echo '<p><a href="'.crma_workspace_url('knowledge',['doc_id'=>(int)$m[1]]).'">Open cited document #'.(int)$m[1].'</a></p>';echo '</section>';}echo '</details>';
}
function crma1212_document_editor($id){global $wpdb;$table=crma_table('documents');if($id){$doc=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.$table.' WHERE id=%d',$id));if($doc){$d=crma_doc_decode(crma_decrypt($doc->body));$approved=get_option('crma121_approved_docs',[]);$revision=hash('sha256',$doc->body);$isApproved=is_array($approved)&&($approved[$id]??'')===$revision;echo '<p><a class="button" href="'.crma_workspace_url('knowledge').'">← Back to knowledge library</a></p><section class="crma-card" id="crma-document"><h2>'.esc_html($doc->title).'</h2><p>'.($isApproved?crma_status_badge('good','Approved for AI'):crma_status_badge('warn','Private · not approved')).'</p>';crma_form('document_edit');echo '<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="revision" value="'.esc_attr(hash('sha256',$doc->body)).'">';crma_field('title','Title',$doc->title);crma_category_field(crma_doc_category($d['category']??'other'));echo '<p><label>Extracted reference text — used by the AI when approved<br><textarea name="body" rows="18" class="large-text">'.esc_textarea((string)($d['text']??'')).'</textarea></label></p><p>'.strlen((string)($d['text']??'')).' bytes of extracted text (256 KiB limit).</p><p><label><input type="checkbox" name="approved" '.checked($isApproved,true,false).'> I approve the saved reference text for customer-facing AI and the selected provider. Do not include confidential or customer data.</label></p>';crma_end('Save reference & AI approval');if(($d['source']??'')==='google_drive'){crma_form('drive_refresh');echo '<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="revision" value="'.esc_attr($revision).'"><p>Refresh the linked Drive file. Changed source content replaces local extracted text and requires review again.</p>';crma_end('Refresh from Google Drive');}crma14_ocr_ui($id,$revision,$d);if(!empty($d['original'])){crma_form('document_reextract');echo '<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="revision" value="'.esc_attr($revision).'"><p>Re-extract original with the current parser. Changed text requires fresh approval; existing text remains intact if extraction fails.</p>';crma_end('Re-extract original');}echo '<details><summary>Replace original file</summary><p>Upload an updated version. This replaces the private original and extracted text only; existing approved answers and prices stay unchanged. Download a backup first if needed.</p>';crma_form('document_replace');echo '<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="revision" value="'.esc_attr(hash('sha256',$doc->body)).'"><label>Replacement file (max 2 MB) <input type="file" name="replacement" accept=".txt,.md,.csv,.tsv,.json,.pdf,.docx,.xlsx,.pptx,.odt,.ods" required></label>';crma_end('Replace file');echo '</details>';if(!empty($d['source']))echo '<p>Source: '.esc_html($d['source']).' · '.esc_html($d['modified']??'').'</p>';if(!empty($d['text'])){echo '<details><summary>Publish a reviewed answer from this reference</summary><p>Review and edit the excerpt before saving. This is a separate approved answer; future file imports will not change it.</p>';crma_form('faq');crma_area('question','Customer question');crma_area('answer','Reviewed answer',substr($d['text'],0,8000));crma_end('Approve answer');echo '</details>';}if(($d['extension']??'')==='csv'&&!empty($d['original'])){echo '<details><summary>Import reviewed CSV into active catalogue or answers</summary><p>Download and review the complete CSV before approval. The exact header must be question,answer or title,description,price_inr. This adds approved rows; it does not overwrite existing rows.</p>';crma_form('approve_document_csv');echo '<input type="hidden" name="id" value="'.$id.'"><p><label>Import as <select name="csv_kind"><option value="services">Fixed-price services</option><option value="faq">Approved answers</option></select></label></p><p><label><input type="checkbox" name="approved" required> I have reviewed every row and approve this information for customers.</label></p>';crma_end('Approve CSV import');echo '</details>';}if(!empty($d['original'])){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('crma_doc_download');echo '<input type="hidden" name="action" value="crma_doc_download"><input type="hidden" name="id" value="'.$id.'">';crma_end('Download private original');}crma_form('delete_document');echo '<input type="hidden" name="id" value="'.$id.'">';crma_end('Delete reference');echo '</section>';}else echo '<p>Document not found. <a href="'.crma_workspace_url('knowledge').'">Return to library</a>.</p>';}}
add_filter('parent_file',function($parent){$page=$_GET['page']??'';if(is_string($page)&&in_array($page,array_map(function($slug){return 'crm-agent-'.$slug;},array_merge(array_keys(crma_sections()),['config'])),true))return 'crm-agent';return $parent;});
