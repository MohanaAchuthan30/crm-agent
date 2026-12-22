<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('ABSPATH', __DIR__);
define('CRMA_VERSION','1.2.0');
$options=[];$transients=[];$http=[];$requests=[];$filters=[];$allowed=true;
function add_action(...$args) {}
function add_filter($hook,$cb,...$args) { global $filters; $filters[$hook]=$cb; }
function plugin_basename($path) { return 'crm-agent/crm-agent.php'; }
function get_site_option($key,$def=false){global $options;return $options[$key]??$def;}
function update_site_option($key,$val){global $options;$options[$key]=$val;return true;}
function delete_site_option($key){global $options;unset($options[$key]);}
function get_site_transient($key){global $transients;return $transients[$key]??false;}
function set_site_transient($key,$val,$ttl=0){global $transients;$transients[$key]=$val;return true;}
function delete_site_transient($key){global $transients;unset($transients[$key]);}
function current_user_can($cap){global $allowed;return $allowed;}
function is_multisite(){return false;}
function wp_next_scheduled($hook){return false;}
function wp_schedule_event(...$args){}
function wp_clear_scheduled_hook($hook){}
function wp_safe_remote_get($url,$args){global $http,$requests;$requests[]=[$url,$args];return $http;}
function wp_remote_retrieve_response_code($data){return $data['code']??0;}
function wp_remote_retrieve_body($data){return $data['body']??'';}
function is_wp_error($data){return false;}
function get_bloginfo($key){return '7.2';}
require __DIR__.'/../knowledge116.php';
require __DIR__.'/../updater120.php';
$n=0;
function ck($yes,$label){global $n;if(!$yes)throw new RuntimeException($label);echo 'PASS '.$label.PHP_EOL;$n++;}
function release_fixture($version='1.2.1') {
    return ['draft'=>false,'prerelease'=>false,'tag_name'=>'v'.$version,'assets'=>[
        ['name'=>'crm-agent-v'.$version.'-standalone.zip','state'=>'uploaded','size'=>123,'digest'=>'sha256:'.str_repeat('a',64),'browser_download_url'=>'https://github.com/MohanaAchuthan/CRM/releases/download/v'.$version.'/crm-agent-v'.$version.'-standalone.zip']
    ]];
}
ck(crma120_repo('https://github.com/MohanaAchuthan/CRM/')==='mohanaachuthan/crm','repository URL normalization');
ck(crma120_repo('mohanaachuthan/crm')==='mohanaachuthan/crm','owner/repo shorthand');
foreach(['http://github.com/a/b','https://evil.test/a/b','https://github.com/a/b?x=1','https://github.com/a/../b','a/.','a/..','https://github.com/a/b/releases','https://github.com@evil.test/a/b','https://github.com/a/b#x','a/b.git'] as $url) ck(crma120_repo($url)==='','bad repository rejected '.$url);
ck(crma120_version('v1.2.10')==='1.2.10','numeric version components');
foreach(['v1.2.1-beta','v01.2.3','1.2','v1.2.3/evil','v1.2.3+dev'] as $tag) ck(crma120_version($tag)==='','invalid stable tag rejected '.$tag);
$r=release_fixture();
$valid=crma120_parse_release($r,'mohanaachuthan/crm');ck($valid['version']==='1.2.1','valid release parsed');
foreach(['draft'=>true,'prerelease'=>true,'tag_name'=>'v1.2.1-beta'] as $k=>$v){$bad=$r;$bad[$k]=$v;ck(crma120_parse_release($bad,'mohanaachuthan/crm')===null,'reject '.$k);}
foreach(['name'=>'crm-agent-source.zip','state'=>'new','size'=>6000001,'digest'=>null,'browser_download_url'=>'https://evil.test/crm.zip'] as $k=>$v){$bad=$r;$bad['assets'][0][$k]=$v;ck(crma120_parse_release($bad,'mohanaachuthan/crm')===null,'invalid asset '.$k);}
$bad=$r;$bad['assets'][]=$bad['assets'][0];ck(crma120_parse_release($bad,'mohanaachuthan/crm')===null,'duplicate asset rejected');
ck(!crma120_save_repo('mohanaachuthan/crm',false),'owner must confirm source');
$allowed=false;ck(!crma120_save_repo('mohanaachuthan/crm',true),'permission required');$allowed=true;
ck(crma120_save_repo('mohanaachuthan/crm',true),'trusted repo saved');
$http=['code'=>200,'body'=>json_encode($r)];
$info=crma120_fetch(true);ck($info['state']==='ok','release fetched');
ck($requests[0][0]==='https://api.github.com/repos/mohanaachuthan/crm/releases/latest','fixed GitHub endpoint');
$nreq=count($requests);crma120_fetch();ck(count($requests)===$nreq,'release result cached');
$update=crma120_update_data($info,'1.2.0');ck($update['new_version']==='1.2.1'&&!isset($update['autoupdate']),'new release not forced automatic');
ck(crma120_update_data($info,'1.2.1')===false,'equal version no update');
ck(crma120_update_data($info,'1.3.0')===false,'downgrade refused');
ck($filters['update_plugins_crm-agent.invalid']('unrelated',[],'other/plugin.php',[])==='unrelated','other plugin unaffected');
$transients['update_plugins']=(object)['response'=>['other/plugin.php'=>(object)['new_version'=>'2.0.0']]];
crma120_publish($info);ck(isset($transients['update_plugins']->response['crm-agent/crm-agent.php']),'native WordPress response published');
ck(isset($transients['update_plugins']->response['other/plugin.php']),'other plugin update preserved');
$http=['code'=>429,'body'=>'{}'];ck(crma120_fetch(true)['state']==='error','API rate limit handled');
ck(crma120_save_repo('',false),'disconnect source');ck(!isset($transients['update_plugins']->response['crm-agent/crm-agent.php']),'disconnect clears pending update');
if(class_exists('ZipArchive')){
    function make_zip($version,$extra='',$php='7.4'){
        $file=tempnam(sys_get_temp_dir(),'crma120-');
        $zip=new ZipArchive();$zip->open($file,ZipArchive::OVERWRITE);
        $zip->addFromString('crm-agent/crm-agent.php',"<?php\n/*\n * Plugin Name: CRM Agent\n * Version: $version\n * Requires PHP: $php\n * Requires at least: 5.8\n */\n");
        if($extra!=='')$zip->addFromString($extra,'test marker');$zip->close();
        return $file;
    }
    $file=make_zip('1.2.1');$release=['version'=>'1.2.1','size'=>filesize($file),'sha256'=>hash_file('sha256',$file)];
    ck(crma120_validate_package($file,$release),'valid matching ZIP accepted');
    $bad=$release;$bad['sha256']=str_repeat('b',64);ck(!crma120_validate_package($file,$bad),'bad digest rejected');
    $bad=$release;$bad['version']='1.2.2';ck(!crma120_validate_package($file,$bad),'header mismatch rejected');
    unlink($file);
    foreach(['crm-agent/tests/test.php','other/file.php','crm-agent/../outside.php'] as $name){
        $file=make_zip('1.2.1',$name);$release=['version'=>'1.2.1','size'=>filesize($file),'sha256'=>hash_file('sha256',$file)];
        ck(!crma120_validate_package($file,$release),'unsafe or development archive rejected '.$name);unlink($file);
    }
    $file=make_zip('1.2.1','','99.0');$release=['version'=>'1.2.1','size'=>filesize($file),'sha256'=>hash_file('sha256',$file)];
    ck(!crma120_validate_package($file,$release),'incompatible PHP package rejected');unlink($file);
}else echo "SKIP ZipArchive fixture construction\n";
echo "$n checks passed\n";
