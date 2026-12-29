<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('ABSPATH', __DIR__);
$options = []; $buckets = []; $ip = '203.0.113.20'; $network = []; $answers = [];
$admin=true;$ssl=true;$test_user=(object)['ID'=>7,'user_pass'=>'synthetic-password-hash'];$password_checks=0;
function current_user_can($cap){global $admin;return $admin&&$cap==='manage_options';}
function is_ssl(){global $ssl;return $ssl;}
function wp_get_current_user(){global $test_user;return $test_user;}
function wp_unslash($s){return stripslashes($s);}
function wp_check_password($password,$hash,$id){global $password_checks;$password_checks++;return $hash==='synthetic-password-hash'&&$password==='synthetic-current-password';}
function add_action(...$args) {}
function get_option($key,$default=false) { global $options; return $options[$key] ?? $default; }
function update_option($key,$value,$autoload=null) { global $options; $options[$key]=$value; return true; }
function crma_ip() { global $ip; return $ip; }
function crma_limit($key,$max,$window) { global $buckets; $buckets[$key]=($buckets[$key]??0)+1; return $buckets[$key]<=$max; }
function crma_hash($value) { return hash('sha256',$value); }
function crma_decrypt($value) { return $value; }
function crma_table($name) { return 'wp_crma_'.$name; }
function crma_ready() { return true; }
function wp_safe_remote_post($url,$args) { global $network,$answers; $network[]=[$url,$args]; return ['code'=>200,'body'=>json_encode($answers)]; }
function wp_remote_retrieve_response_code($r) { return $r['code']; }
function wp_remote_retrieve_body($r) { return $r['body']; }
function is_wp_error($r) { return false; }
function wp_parse_url($url,$part) { return parse_url($url,$part); }
function home_url($path) { return 'https://example.test/'; }
class MockDB {
    public $claimed=[]; public $deletes=[];
    public function prepare($sql,...$args) { return [$sql,$args]; }
    public function query($q) {
        [$sql,$args]=$q;
        if(strpos($sql,'INSERT IGNORE')===0) {
            if(isset($this->claimed[$args[0]]))return 0;
            $this->claimed[$args[0]]=$args[1];return 1;
        }
        $this->deletes[]=$sql;return 2;
    }
}
$wpdb=new MockDB();
require __DIR__.'/../security119.php';
require __DIR__.'/../maintenance.php';
$n=0;
function ck($yes,$name){global $n;if(!$yes)throw new RuntimeException($name);$n++;echo "PASS $name\n";}
$direct=['REMOTE_ADDR'=>'203.0.113.20','HTTP_X_FORWARDED_FOR'=>'198.51.100.9'];
ck(crma119_client_ip($direct,[])==='203.0.113.20','untrusted forwarded header ignored');
ck(crma119_client_ip($direct,['10.0.0.0/8'])==='203.0.113.20','unlisted proxy ignored');
ck(crma119_client_ip(['REMOTE_ADDR'=>'10.0.0.2','HTTP_X_FORWARDED_FOR'=>'192.0.2.99, 198.51.100.9, 10.0.0.3'],['10.0.0.0/8'])==='198.51.100.9','rightmost untrusted client selected');
ck(crma119_client_ip(['REMOTE_ADDR'=>'10.0.0.2','HTTP_X_FORWARDED_FOR'=>'bad, 198.51.100.9'],['10.0.0.0/8'])==='10.0.0.2','invalid chain fails closed');
ck(crma119_client_ip(['REMOTE_ADDR'=>'10.0.0.2','HTTP_X_FORWARDED_FOR'=>'10.0.0.3'],['10.0.0.0/8'])==='10.0.0.2','all-trusted chain falls back');
ck(crma119_client_ip(['REMOTE_ADDR'=>'2001:db8::1','HTTP_X_FORWARDED_FOR'=>'2001:db9::5'],['2001:db8::/32'])==='2001:db9::5','IPv6 trusted range');
ck(crma119_proxy_list('0.0.0.0/0')===null,'reject IPv4 trust all');
ck(crma119_proxy_list('::/0')===null,'reject IPv6 trust all');
ck(crma119_proxy_list('example.test')===null,'reject hostname');
ck(crma119_proxy_list('10.0.0.1/33')===null,'reject invalid prefix');
ck(crma119_proxy_list('10.0.0.1, 2001:db8::1')===['10.0.0.1/32','2001:db8::1/128'],'normalize explicit hosts');
$h=crma_hash('customer@example.test');$attacker=(object)['id'=>10];$victim=(object)['id'=>11];
for($x=0;$x<5;$x++)ck(crma119_otp_allowed('verify',$attacker,$h),'attacker attempt '.$x);
ck(!crma119_otp_allowed('verify',$attacker,$h),'attacker capped');
ck(crma119_otp_allowed('verify',$victim,$h),'victim can verify despite attacker on same IP');
for($x=0;$x<3;$x++)ck(crma119_otp_allowed('request',$attacker,$h),'attacker request '.$x);
ck(!crma119_otp_allowed('request',$attacker,$h),'attacker request capped');
ck(crma119_otp_allowed('request',$victim,$h),'victim request not blocked by attacker session');
for($x=0;$x<35;$x++)ck(crma119_ip('start',120),'shared IP visitor '.$x);
ck(!crma119_captcha_ok(null),'OTP CAPTCHA required by default');
$options['crma119_captcha']=['enabled'=>true,'sitekey'=>'public'];$options['crma119_captcha_secret']='synthetic-secret';
ck(!crma119_captcha_ok(null),'missing configured CAPTCHA rejected');
$answers=['success'=>true,'action'=>'crma_otp','hostname'=>'example.test'];
ck(crma119_captcha_ok('valid-test-token'),'valid action and hostname');
ck(!crma119_captcha_ok('valid-test-token'),'local replay refused');
$answers['hostname']='unrelated.test';ck(!crma119_captcha_ok('wrong-host-token'),'wrong hostname refused');
$answers['hostname']='example.test';$answers['action']='other';ck(!crma119_captcha_ok('wrong-action-token'),'wrong action refused');
$answers['action']='crma_otp';$answers['success']=false;ck(!crma119_captcha_ok('provider-denied'),'provider denial fails closed');
ck(count($network)===4,'only distinct valid-format tokens contact provider');
$buckets=[];$ip='203.0.113.20';for($i=0;$i<12;$i++)ck(crma14_ai_allowed((object)['id'=>$i+1]),'individual AI allocation');
ck(!crma14_ai_allowed((object)['id'=>99]),'one IP cannot spend all site budget');ck($buckets['qa-ai-site']===12,'rejected individual never consumes shared budget');
$ip='203.0.113.21';ck(crma14_ai_allowed((object)['id'=>100]),'other IP still has capacity');
$buckets=[];for($i=0;$i<3;$i++){$ip='203.0.113.'.($i+1);ck(crma14_mail_allowed($h),'recipient allocation');}
$ip='203.0.113.9';ck(!crma14_mail_allowed($h),'distributed requests to same recipient capped');
$buckets=[];$ip='203.0.113.30';for($i=0;$i<12;$i++)ck(crma14_mail_allowed(crma_hash('recipient'.$i)),'individual email allocation');
ck(!crma14_mail_allowed(crma_hash('extra')),'one IP cannot email arbitrary recipients unbounded');
$buckets=[];$options['crma14_security_limits']=['ai_hour'=>40,'ai_ip'=>10,'mail_day'=>25];
for($i=0;$i<32;$i++){$ip='203.0.113.'.($i+1);ck(crma14_ai_allowed((object)['id'=>$i+1]),'distributed site allocation');}
$ip='203.0.113.99';ck(!crma14_ai_allowed((object)['id'=>99])&&!empty($options['crma14_budget_alert']),'anonymous budget and owner alert enforced');
for($i=0;$i<8;$i++){$ip='203.0.113.'.($i+100);ck(crma14_ai_allowed((object)['id'=>$i+100,'customer'=>$i+100]),'verified reserve remains available');}
$ip='203.0.113.150';ck(!crma14_ai_allowed((object)['id'=>150,'customer'=>150]),'total budget enforced');
$buckets=[];for($i=0;$i<25;$i++){$ip='203.0.113.'.($i+1);ck(crma14_mail_allowed(crma_hash('mail'.$i)),'site email allocation');}
$ip='203.0.113.99';ck(!crma14_mail_allowed(crma_hash('mail-over')),'site daily mail budget enforced');
$buckets=[];for($i=0;$i<8;$i++)ck(!crma14_start_required(),'normal session start');
ck(crma14_start_required(),'burst requires challenge');
ck(crma119_cleanup(),'cleanup completes');
ck(count($wpdb->deletes)===3,'upgrade preserves conversation data without explicit opt-in');
$options['crma14_security_limits']['retention_enabled']=true;$wpdb->deletes=[];ck(crma119_cleanup(),'explicit retention cleanup succeeds');
ck(count($wpdb->deletes)===6,'opted-in cleanup includes retention tables');
ck(!empty($options['crma119_cleanup_last']['ok']),'cleanup records status');
$buckets=[];$admin=false;ck(!crma_backup_reauth('synthetic-current-password'),'backup export requires manage_options');$admin=true;
$ssl=false;ck(!crma_backup_reauth('synthetic-current-password'),'backup export requires HTTPS');$ssl=true;
ck(!crma_backup_reauth(null)&&!crma_backup_reauth([])&&!crma_backup_reauth(str_repeat('x',4097))&&$password_checks===0,'backup rejects missing, malformed and oversized authentication without password hashing');
ck(crma_backup_reauth('synthetic-current-password'),'current WordPress password permits backup authentication');
for($i=0;$i<4;$i++)ck(!crma_backup_reauth('wrong-password'),'incorrect backup authentication denied');
ck(!crma_backup_reauth('synthetic-current-password')&&$password_checks===5,'backup authentication rate limited before password hashing');
$test_user->ID=8;ck(crma_backup_reauth('synthetic-current-password'),'backup authentication rate limit isolated per user');
echo "$n checks passed\n";
