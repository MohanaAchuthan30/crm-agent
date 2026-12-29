<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);
$options=[];$failed_option='';function get_option($k,$default=false){global $options;return $options[$k]??$default;}
function update_option($k,$v,$autoload=null){global $options,$failed_option;if($k===$failed_option)return false;$options[$k]=$v;return true;}
function delete_option($k){global $options;unset($options[$k]);return true;}function wp_json_encode($v){return json_encode($v);}
function add_action(...$args){}function is_multisite(){return false;}function is_email($s){return filter_var($s,FILTER_VALIDATE_EMAIL)!==false;}
function wp_parse_url($s){return parse_url($s);}function wp_http_validate_url($s){return preg_match('~^https://example\.test/~',$s)?$s:false;}
function crma_encrypt($v){return 'test-encrypted:'.base64_encode($v);}function crma_decrypt($v){return strpos($v,'test-encrypted:')===0?base64_decode(substr($v,15),true):$v;}function absint($v){return abs((int)$v);}
require __DIR__.'/../integrations.php';require __DIR__.'/../sources.php';require __DIR__.'/../payments.php';require __DIR__.'/../brand.php';require __DIR__.'/../analytics.php';
$n=0;function ck($ok,$name){global $n;if(!$ok)throw new RuntimeException($name);$n++;echo "PASS $name\n";}
ck(crma_smtp_valid('smtp.example.com',587,'user','owner@example.com'),'SMTP TLS settings');
ck(!crma_smtp_valid('smtp.example.com',25,'user','owner@example.com'),'SMTP insecure port refused');
ck(!crma_smtp_valid('127.0.0.1',587,'user','owner@example.com'),'SMTP IP literal refused');
$options['crma_smtp']=['host'=>'smtp.example.com','port'=>587,'user'=>'owner','from'=>'owner@example.com'];$options['crma_smtp_secret']='synthetic-legacy-password';
ck(crma_smtp_password()==='synthetic-legacy-password','legacy SMTP credential remains usable');$old=$options;
ck(!crma_smtp_save('smtp.other.example',587,'owner','owner@example.com','')&&$options===$old,'empty password cannot transfer existing SMTP credential to another host');
ck(!crma_smtp_save('smtp.example.com',465,'owner','owner@example.com','')&&$options===$old,'empty password cannot change SMTP port');
ck(!crma_smtp_save('smtp.example.com',587,'other-user','owner@example.com','')&&$options===$old,'empty password cannot change SMTP username');
ck(crma_smtp_save('SMTP.example.com',587,'owner','billing@example.com','')&&crma_smtp_password()==='synthetic-legacy-password','unchanged SMTP destination and edited sender retain password');
ck(strpos(crma_decrypt($options['crma_smtp_secret']),'crma-smtp-v1:')===0,'saved legacy SMTP password migrated to encrypted destination-bound envelope');
$old_config=$options['crma_smtp'];$old_cipher=$options['crma_smtp_secret'];
ck(crma_smtp_save('smtp.other.example',587,'owner','owner@example.com','synthetic-new-password'),'new destination accepts explicitly entered new SMTP password');
ck(crma_smtp_password()==='synthetic-new-password'&&crma_smtp_password($old_config,$options['crma_smtp_secret'])===''&&crma_smtp_password($options['crma_smtp'],$old_cipher)==='','mismatched SMTP endpoint and encrypted secret fail closed');
$next_config=$options['crma_smtp'];$next_cipher=$options['crma_smtp_secret'];$options['crma_smtp_secret']=$old_cipher;
ck(!crma_mail('owner@example.com','Synthetic test','No network call should be made'),'mismatched secret blocks SMTP send before mail transport');$options['crma_smtp_secret']=$next_cipher;
$failed_option='crma_smtp';ck(!crma_smtp_save('smtp.third.example',587,'owner','owner@example.com','synthetic-third-password')&&$options['crma_smtp']===$next_config&&crma_smtp_password()==='synthetic-new-password','failed configuration write keeps previous destination and credential');$failed_option='';
ck(crma_google_credential('{"type":"service_account","client_email":"a@example.com","private_key":"invalid"}')===null,'malformed Google private key refused');
ck(crma_drive_id('https://drive.google.com/drive/folders/abcdefghijk')==='abcdefghijk','Drive folder link');
ck(crma_drive_id('https://docs.google.com/document/d/abcdefghijk/edit')==='abcdefghijk','Google Docs link');
ck(crma_drive_id('https://drive.google.com.evil.test/file/d/abcdefghijk')===null,'Drive impostor refused');
ck(crma_drive_id('http://drive.google.com/file/d/abcdefghijk')===null,'insecure Drive link refused');
$options['active_plugins']=['google-site-kit/google-site-kit.php','elementor/elementor.php','woocommerce/woocommerce.php'];
ck(in_array('Site Kit by Google',crma_detected_plugins(),true)&&in_array('Elementor',crma_detected_plugins(),true),'plugin discovery');
ck(crma_brand_pick(['brand_source'=>'auto'],['elementor_primary'=>['color'=>'#73c1df','label'=>'Elementor']])['color']==='#73c1df','automatic theme brand selection');
ck(crma_brand_ink('#ffffff')==='#000000'&&crma_brand_ink('#000000')==='#ffffff','contrast selection');
ck(crma_luminance(crma_brand_dark('#73c1df'))<=0.17,'dark brand button remains legible');
$options['crma_test_checkout']='1';$options['crma_rzp_id']='rzp_live_test';$options['crma_rzp_secret']='synthetic';
ck(!crma_payment_ready(),'live payment key refused');
$options['crma_rzp_id']='rzp_test_SYNTHETIC';ck((bool)crma_payment_ready(),'explicit test checkout accepted');
$sig=hash_hmac('sha256','order_abc|pay_xyz','synthetic');ck(crma_signature_valid('order_abc','pay_xyz',$sig,'synthetic'),'Razorpay signature valid');
ck(!crma_signature_valid('order_abc','pay_other',$sig,'synthetic'),'wrong payment signature rejected');
$p=(object)['receipt'=>'receipt-1','amount'=>50000];ck(crma_order_valid(['id'=>'order_abc','receipt'=>'receipt-1','amount'=>50000,'currency'=>'INR'],$p),'approved order identity and amount');
ck(!crma_order_valid(['id'=>'order_abc','receipt'=>'receipt-1','amount'=>1,'currency'=>'INR'],$p),'tampered amount rejected');
$events=[['session_id'=>1,'name'=>'chat_started'],['session_id'=>1,'name'=>'answered'],['session_id'=>2,'name'=>'chat_started']];
ck(crma_funnel($events,['chat_started','answered'])===[2,1],'session funnel counts');
echo "$n checks passed\n";
