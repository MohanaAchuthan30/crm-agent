<?php
if(PHP_SAPI!=='cli')exit(1);
define('ABSPATH',__DIR__);
define('CRMA_VERSION','1.2.16');
function add_action(...$args){} function add_filter(...$args){}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function esc_attr($s){return esc_html($s);} function esc_url($s){return esc_html($s);}
function admin_url($p){return 'https://example.test/wp-admin/'.$p;}
function add_query_arg($a,$url){return $url.'?'.http_build_query($a);}
function crma_brand_css($cfg){return '--crma-color:#6bc2df;--crma-on-color:#172334;--crma-dark:#245b66;--crma-on-dark:#fff;';}
function crma_cfg(){return ['provider'=>'gemini'];}
function crma124_site_title(){return 'Synthetic business';}
function crma_sections(){return ['overview'=>'Overview','ai'=>'AI & integrations','knowledge'=>'Knowledge centre','services'=>'Services & pricing','customers'=>'Customers & history','quotes'=>'Quotations & payments','projects'=>'Projects','analytics'=>'Analytics & funnels','gaps'=>'Knowledge gaps','deployment'=>'Deployment','security'=>'Security & upgrades'];}
function crma118_external(){return ['gemini'=>'Gemini'];}
function crma118_secret($id){return $id==='gemini'?'synthetic':($id==='google'?'synthetic':'');}
function crma118_fingerprint($id){return $id.'-current';}
function crma122_chat_state($cfg){return ['provider'=>'gemini','label'=>'Gemini','external_ai'=>true,'mode'=>'ai'];}
function crma14_sync_read($key){global $driveJob;return $key==='crma14_sync_config'?['link'=>['id'=>'synthetic']]:($driveJob??['phase'=>'done']);}
function crma_detected_plugins(){return ['Site Kit by Google'];}
function crma121_approved_documents(){return [['id'=>1]];}
function get_privacy_policy_url(){return 'https://example.test/privacy';}
function crma_table($name){return $name;}
$wpdb=new class{function get_var($q){return 2;}};
$options=['crma118_test_gemini'=>['at'=>1700000000,'finger'=>'gemini-current','ok'=>true],'crma118_test_ga4'=>['at'=>1700000000,'finger'=>'ga4-old','ok'=>true],'crma118_test_gsc'=>['at'=>1700000000,'finger'=>'gsc-current','ok'=>false]];
function get_option($k,$d=false){global $options;return $options[$k]??$d;}
require __DIR__.'/../workspace.php';
function ck15($v,$label){if(!$v)throw new RuntimeException($label);echo 'PASS '.$label.PHP_EOL;}
$groups=crma_dashboard_groups();$routes=[];foreach($groups as $g)$routes=array_merge($routes,$g[2]);
$expected=array_keys(crma_sections());sort($expected);sort($routes);
ck15(count($groups)===6&&$routes===$expected,'six primary work areas retain all eleven routes');
ck15(crma_dashboard_test('gemini',true)[0]==='good','current test passes');
ck15(crma_dashboard_test('ga4',true)[1]==='Saved · not tested','stale credential test never appears connected');
ck15(crma_dashboard_test('gsc',true)[0]==='bad','failed test shown');
ck15(crma_dashboard_test('rzp',false)[1]==='Not configured','unconfigured service not marked connected');
$c=crma_dashboard_connections(crma_cfg());
ck15($c['existing'][3]==='Detected · not verified'&&$c['drive'][3]==='Last scan completed','detected plugin and completed Drive scan are distinct');
$driveJob=['phase'=>'done','missing_files'=>['test-file'=>'Previously visible']];
ck15(crma_dashboard_connections(crma_cfg())['drive'][3]==='Sync has warnings','missing Drive references are visible in connection health');
unset($driveJob);

$options['crma123_last_attempt']=['provider'=>'gemini','finger'=>'gemini-current','route'=>'provider_error','at'=>1700000000];
ck15(crma_dashboard_connections(crma_cfg())['ai'][3]==='Active · last chat needs attention','runtime failure visible even if test passed');
unset($options['crma123_last_attempt']);
foreach(array_keys(crma_sections()) as $page){ob_start();crma_workspace_start($page);crma_workspace_end();$html=ob_get_clean();ck15(substr_count($html,'aria-current="true"')===1,'primary navigation active for '.$page);}
$knowledgeRoutes=[
    ['knowledge',[],'Knowledge library','page=crm-agent-knowledge'],
    ['services',[],'Knowledge library','page=crm-agent-knowledge'],
    ['knowledge',['knowledge_view'=>'answers'],'Approved answers','knowledge_view=answers'],
    ['knowledge',['knowledge_view'=>'website'],'Website import','knowledge_view=website'],
    ['knowledge',['knowledge_view'=>'drive'],'Google Drive','knowledge_view=drive'],
    ['gaps',[],'Unanswered questions','page=crm-agent-gaps'],
    ['knowledge',['knowledge_view'=>['unexpected']],'Knowledge library','page=crm-agent-knowledge'],
    ['knowledge',['knowledge_view'=>'invalid'],'Knowledge library','page=crm-agent-knowledge'],
];
$fixture='';
foreach($knowledgeRoutes as [$page,$query,$label,$route]){
    $_GET=$query;
    ob_start();crma_workspace_start($page);crma_workspace_end();$content=ob_get_clean();
    ck15(substr_count($content,'aria-label="Knowledge sections"')===1&&substr_count($content,'class="crma-subnav')===1,'one knowledge navigation: '.$label);
    ck15(substr_count($content,'aria-current="page"')===1&&preg_match('/aria-current="page" href="[^"]*'.preg_quote($route,'/').'[^"]*">'.preg_quote($label,'/').'<\/a>/',$content),'correct active knowledge route: '.$label);
    foreach(['Knowledge library','Approved answers','Website import','Google Drive','Unanswered questions'] as $item)ck15(strpos($content,'>'.$item.'</a>')!==false,'knowledge navigation includes '.$item);
    ck15(strpos($content,'<h1>Knowledge centre</h1>')!==false,'consistent knowledge heading: '.$label);
    if($page==='services')$fixture=$content;
}
$_GET=[];
if(isset($argv[1]))file_put_contents($argv[1].'.knowledge.html',$fixture);
ob_start();crma_workspace_start('overview');crma_overview();crma_workspace_end();$html=ob_get_clean();
ck15(strpos($html,'Connection health')!==false&&strpos($html,'Test failed')!==false&&strpos($html,'Saved · not tested')!==false&&strpos($html,'synthetic</')===false,'overview exposes states without secrets');
if(isset($argv[1]))file_put_contents($argv[1],$html);
