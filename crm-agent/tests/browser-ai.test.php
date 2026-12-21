<?php
if(PHP_SAPI!=="cli") { http_response_code(404); exit; }
// Isolated PHP test harness, not WordPress integration test.
define('ABSPATH',__DIR__);function add_filter(...$args){} function add_action(...$args){} function get_option($k,$d=false){return $d;}
require __DIR__.'/../core.php';require __DIR__.'/../integrations.php';
$rows=[];for($i=1;$i<=32;$i++)$rows[]=(object)['id'=>$i,'question'=>'Question '.$i,'answer'=>'Approved '.$i];
$n=0;function check($ok,$label){global $n;if(!$ok)throw new RuntimeException($label);$n++;echo "PASS $label\n";}
check(isset(crma_providers()['browser']),'browser provider registered');check(crma_provider_call(['provider'=>'browser'],'test','private')===null,'browser mode cannot call external provider');check(crma_local_answer('1',$rows)==='Approved 1','approved answer only');check(crma_local_answer('30',$rows)==='Approved 30','last eligible answer');foreach(['0','31','32','999','1<script>','1 OR 1=1',1,[],null] as $bad)check(crma_local_answer($bad,$rows)===null,'reject invalid or unlisted ID '.json_encode($bad));$rows[0]->question=str_repeat('x',301);check(crma_local_answer('1',$rows)===null,'oversized question excluded');echo "$n checks passed\n";
