<?php
if(PHP_SAPI!=="cli") { http_response_code(404); exit; }
// Isolated PHP test harness, not WordPress integration test.
define('ABSPATH',__DIR__);function add_filter(...$args){} function add_action(...$args){} function get_option($k,$d=false){return $d;}
require __DIR__.'/../core.php';require __DIR__.'/../integrations.php';
$rows=[];for($i=1;$i<=32;$i++)$rows[]=(object)['id'=>$i,'question'=>'Question '.$i,'answer'=>'Approved '.$i];
$n=0;function check($ok,$label){global $n;if(!$ok)throw new RuntimeException($label);$n++;echo "PASS $label\n";}
check(isset(crma_providers()['browser']),'legacy browser setting retained');check(crma_provider_call(['provider'=>'browser'],'test','private')===null,'browser mode cannot call external provider');check(!function_exists('crma_local_answer'),'local answer path removed');echo "$n checks passed\n";
