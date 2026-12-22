<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',__DIR__);
$options=[];function get_option($k,$default=false){global $options;return $options[$k]??$default;}
function add_action(...$args){}function is_multisite(){return false;}function is_email($s){return filter_var($s,FILTER_VALIDATE_EMAIL)!==false;}
function wp_parse_url($s){return parse_url($s);}function wp_http_validate_url($s){return preg_match('~^https://example\.test/~',$s)?$s:false;}
function crma_decrypt($v){return $v;}function absint($v){return abs((int)$v);}
require __DIR__.'/../integrations.php';require __DIR__.'/../sources.php';require __DIR__.'/../payments.php';require __DIR__.'/../brand.php';require __DIR__.'/../analytics.php';
$n=0;function ck($ok,$name){global $n;if(!$ok)throw new RuntimeException($name);$n++;echo "PASS $name\n";}
ck(crma_smtp_valid('smtp.example.com',587,'user','owner@example.com'),'SMTP TLS settings');
ck(!crma_smtp_valid('smtp.example.com',25,'user','owner@example.com'),'SMTP insecure port refused');
ck(!crma_smtp_valid('127.0.0.1',587,'user','owner@example.com'),'SMTP IP literal refused');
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
