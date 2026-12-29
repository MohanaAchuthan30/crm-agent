<?php
if(!defined('ABSPATH'))exit;
// Advanced knowledge features. Never use a different provider credential implicitly.
function crma14_embedding_config($cfg){
    $id=$cfg['provider']??'';
    if(!in_array($id,['gemini','openai'],true)||!function_exists('crma118_secret'))return null;
    $enabled=get_option('crma14_embedding_enabled',[]);
    if(!is_array($enabled)||($enabled['provider']??'')!==$id||!hash_equals((string)($enabled['finger']??''),crma118_fingerprint($id)))return null;
    $state=crma122_chat_state($cfg);
    if(empty($state['external_ai'])||($state['provider']??'')!==$id)return null;
    return ['provider'=>$id,'model'=>$id==='gemini'?'gemini-embedding-001':'text-embedding-3-small','finger'=>crma118_fingerprint($id)];
}
function crma14_vector($v){
    if(!is_array($v)||count($v)!==768)return null;$norm=0.0;$out=[];
    foreach($v as $n){if(!is_int($n)&&!is_float($n))return null;$n=(float)$n;if(!is_finite($n)||abs($n)>100000)return null;$out[]=$n;$norm+=$n*$n;}
    if($norm<=0||!is_finite($norm))return null;$norm=sqrt($norm);foreach($out as &$n)$n/=$norm;unset($n);
    return base64_encode(pack('g*',...$out));
}
function crma14_vector_decode($s){
    if(!is_string($s)||strlen($s)!==4096)return null;$b=base64_decode($s,true);if(!is_string($b)||strlen($b)!==3072)return null;
    $v=array_values(unpack('g*',$b));foreach($v as $n)if(!is_finite($n)||abs($n)>1.001)return null;return $v;
}
function crma14_embeddings($ec,$texts,$query=false,$timeout=8){
    if(!$texts||count($texts)>24)return null;
    foreach($texts as $t)if(!is_string($t)||trim($t)===''||strlen($t)>6500)return null;
    $key=crma118_secret($ec['provider']);if(!$key)return null;
    $headers=['Content-Type'=>'application/json'];$model=$ec['model'];
    if($ec['provider']==='gemini'&&$model==='gemini-embedding-001'){
        $url='https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-001:batchEmbedContents';$headers['x-goog-api-key']=$key;$requests=[];
        foreach($texts as $t)$requests[]=['model'=>'models/gemini-embedding-001','content'=>['parts'=>[['text'=>$t]]],'taskType'=>$query?'RETRIEVAL_QUERY':'RETRIEVAL_DOCUMENT','outputDimensionality'=>768];
        $body=['requests'=>$requests];
    }elseif($ec['provider']==='openai'&&$model==='text-embedding-3-small'){
        $url='https://api.openai.com/v1/embeddings';$headers['Authorization']='Bearer '.$key;$body=['model'=>$model,'input'=>array_values($texts),'dimensions'=>768,'encoding_format'=>'float'];
    }else return null;
    $r=wp_safe_remote_post($url,['headers'=>$headers,'body'=>wp_json_encode($body),'timeout'=>max(1,min(12,$timeout)),'redirection'=>0,'limit_response_size'=>800000]);
    if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return null;
    $d=json_decode(wp_remote_retrieve_body($r),true);$out=[];if(!is_array($d))return null;
    if($ec['provider']==='gemini'){foreach((array)($d['embeddings']??[]) as $item){if(!is_array($item))return null;$v=crma14_vector($item['values']??null);if(!$v)return null;$out[]=$v;}}
    else{foreach((array)($d['data']??[]) as $item){if(!is_array($item))return null;$i=$item['index']??null;if(!is_int($i)||$i<0||$i>=count($texts)||isset($out[$i]))return null;$v=crma14_vector($item['embedding']??null);if(!$v)return null;$out[$i]=$v;}ksort($out);}
    return count($out)===count($texts)?array_values($out):null;
}
function crma14_semantic_key($s){return hash('sha256',wp_json_encode([$s['id'],$s['kind'],$s['title'],$s['text'],$s['price_inr']??null]));}
function crma14_index_read($ec){
    $raw=get_option('crma14_embedding_index','');$d=is_string($raw)&&strlen($raw)<9000000?json_decode(crma_decrypt($raw),true):null;
    return is_array($d)&&($d['finger']??'')===$ec['finger']&&($d['model']??'')===$ec['model']&&is_array($d['items']??null)?$d:['finger'=>$ec['finger'],'model'=>$ec['model'],'items'=>[]];
}
function crma14_all_sources(){
    global $wpdb;$stats=[];$docs=crma1214_documents($stats);
    return crma121_sources('',[],$wpdb->get_results('SELECT id,question,answer FROM '.crma_table('knowledge').' ORDER BY id'),crma_catalogue_ai(),$docs);
}
function crma14_lock($name,$seconds=90){
    global $wpdb;$token=time()+$seconds;
    if(add_option($name,$token,'',false))return $token;
    $old=get_option($name,0);if((int)$old>=time())return false;
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s",$name,(string)$old));wp_cache_delete($name,'options');wp_cache_delete('notoptions','options');
    return add_option($name,$token,'',false)?$token:false;
}
function crma14_unlock($name,$token){
    global $wpdb;$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s",$name,(string)$token));wp_cache_delete($name,'options');wp_cache_delete('notoptions','options');
}
function crma14_index_step(){
    if(!current_user_can('manage_options')&&(!function_exists('wp_doing_cron')||!wp_doing_cron()))return false;
    $cfg=crma_cfg();$cfg['provider']=crma_active_provider($cfg);$ec=crma14_embedding_config($cfg);if(!$ec)return false;
    $status=get_option('crma14_index_status',[]);
    if(function_exists('wp_doing_cron')&&wp_doing_cron()&&($status['state']??'')==='Complete'&&time()-($status['at']??0)<3600)return true;
    $lock=crma14_lock('crma14_index_lock');if(!$lock)return false;
    try{
        $sources=crma14_all_sources();$total=count($sources);
        if($total>1000){update_option('crma14_index_status',['at'=>time(),'state'=>'Corpus exceeds 1000 passages; BM25 remains active','total'=>$total,'indexed'=>0],false);return false;}
        $index=crma14_index_read($ec);$keep=[];$pending=[];$text=[];
        foreach($sources as $s){$k=crma14_semantic_key($s);if(isset($index['items'][$k])&&is_string($index['items'][$k]))$keep[$k]=$index['items'][$k];elseif(count($pending)<24){$pending[]=$k;$text[]=crma121_clip($s['title']."\n".$s['text'],6500);}}
        $state='Complete';
        if($pending){
            if(!crma_limit('semantic-index',200,86400))$state='Daily indexing request limit reached';
            else{$vectors=crma14_embedding_config(crma_cfg())===$ec?crma14_embeddings($ec,$text):null;if($vectors){foreach($pending as $i=>$k)$keep[$k]=$vectors[$i];$state=count($keep)===$total?'Complete':'Indexing';}else $state='Embedding endpoint failed; existing lexical retrieval retained';}
        }
        // A credential/configuration change cannot commit or reuse a previous index.
        $current=crma14_embedding_config(crma_cfg());if(!$current||$current!==$ec)return false;
        if($index['items']!==$keep){$index['items']=$keep;update_option('crma14_embedding_index',crma_encrypt(wp_json_encode($index)),false);}
        update_option('crma14_index_status',['at'=>time(),'state'=>$state,'total'=>$total,'indexed'=>count($keep)],false);
        return $state==='Complete'||$state==='Indexing';
    }finally{crma14_unlock('crma14_index_lock',$lock);}
}
function crma14_index_ready($cfg,$sources){
    $ec=crma14_embedding_config($cfg);if(!$ec||!$sources||count($sources)>1000)return null;
    $idx=crma14_index_read($ec);foreach($sources as $s)if(!isset($idx['items'][crma14_semantic_key($s)]))return null;
    return ['config'=>$ec,'items'=>$idx['items']];
}
function crma14_hybrid_rank($sources,$query,$history,$index,$vector,$limit=18){
    $q=crma14_vector_decode($vector);if(!$q)return crma1214_rank($sources,$query,'',$history,$limit);
    $semantic=[];$by=[];foreach($sources as $s){$id=$s['id'];$by[$id]=$s;$v=crma14_vector_decode($index[crma14_semantic_key($s)]??null);if(!$v)continue;$score=0.0;foreach($v as $i=>$n)$score+=$n*$q[$i];$semantic[$id]=$score;}
    arsort($semantic,SORT_NUMERIC);$fused=[];$i=0;foreach(array_slice($semantic,0,36,true) as $id=>$score)$fused[$id]=1/(40+(++$i));
    $i=0;foreach(crma1214_rank($sources,$query,'',$history,36) as $s){$id=$s['id'];$fused[$id]=($fused[$id]??0)+1/(40+(++$i));}
    arsort($fused,SORT_NUMERIC);$out=[];$seen=[];$per=[];
    foreach($fused as $id=>$score){$s=$by[$id];$group=preg_replace('/p[0-9]+$/','',$id);$hash=hash('sha256',$s['text']);if(isset($seen[$hash])||($per[$group]??0)>=5)continue;$seen[$hash]=true;$per[$group]=($per[$group]??0)+1;$out[]=$s;if(count($out)>=$limit)break;}
    return $out?:crma1214_rank($sources,$query,'',$history,$limit);
}
function crma14_embedding_save($enable){
    if(!current_user_can('manage_options'))return false;
    if(!$enable){delete_option('crma14_embedding_enabled');delete_option('crma14_embedding_index');delete_option('crma14_index_status');wp_clear_scheduled_hook('crma14_index_tick');return true;}
    $cfg=crma_cfg();$id=crma_active_provider($cfg);$state=crma122_chat_state($cfg);
    if(!in_array($id,['openai','gemini'],true)||empty($state['external_ai']))return false;
    update_option('crma14_embedding_enabled',['provider'=>$id,'finger'=>crma118_fingerprint($id)],false);crma14_advanced_schedule();return true;
}
function crma14_embedding_ui(){
    $cfg=crma_cfg();$cfg['provider']=crma_active_provider($cfg);$enabled=(bool)crma14_embedding_config($cfg);$s=get_option('crma14_index_status',[]);
    echo '<section class="crma-card"><h2>Semantic search</h2><p>Optional hybrid vector and keyword search for large knowledge libraries. Uses the existing selected Gemini or OpenAI key; indexing and query embeddings consume provider quota and may cost money. Other providers use multilingual keyword retrieval. Up to 1,000 passages; indexes contain approved, redacted text representations only.</p>';
    crma_form('semantic_settings');echo '<p><label><input type="checkbox" name="enabled" '.checked($enabled,true,false).'> Authorize semantic indexing and query embeddings with the current provider</label></p>';crma_end('Save semantic search');
    if($enabled){echo '<p>'.esc_html($s['state']??'Waiting for index').' · '.(int)($s['indexed']??0).' / '.(int)($s['total']??0).' passages. Automatic background batches and an optional manual next batch.</p>';crma_form('semantic_step');crma_end('Index next batch');}
    echo '</section>';
}

// Local OCR: bounded pipes, fixed binaries/options, no temporary public files.
function crma14_ocr_supported(){
    foreach(['/usr/bin/prlimit','/usr/bin/pdfinfo','/usr/bin/pdftoppm','/usr/bin/tesseract'] as $bin)if(!is_executable($bin))return false;
    return function_exists('proc_open');
}
function crma14_process($cmd,$input,$max,$deadline){
    if(microtime(true)>=$deadline)return null;$pipes=[];
    $p=@proc_open(array_merge(['/usr/bin/prlimit','--as=536870912','--cpu=7','--nofile=64','--'], $cmd),[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,['PATH'=>'/usr/bin:/bin','LANG'=>'C.UTF-8','LC_ALL'=>'C.UTF-8','OMP_THREAD_LIMIT'=>'1'],['bypass_shell'=>true]);
    if(!is_resource($p))return null;foreach($pipes as $f)stream_set_blocking($f,false);$offset=0;$out='';$exit=null;$ok=true;
    try{
        while(microtime(true)<$deadline){
            if(isset($pipes[0])){if($offset>=strlen($input)){fclose($pipes[0]);unset($pipes[0]);}else{$n=@fwrite($pipes[0],substr($input,$offset,16384));if($n===false){$ok=false;break;}$offset+=$n;}}
            if(isset($pipes[1])){$part=@fread($pipes[1],16384);if(is_string($part))$out.=$part;if(strlen($out)>$max){$ok=false;break;}if(feof($pipes[1])){fclose($pipes[1]);unset($pipes[1]);}}
            if(isset($pipes[2])){@fread($pipes[2],8192);if(feof($pipes[2])){fclose($pipes[2]);unset($pipes[2]);}}
            $st=proc_get_status($p);if(!$st['running']&&$exit===null)$exit=$st['exitcode'];
            if($exit!==null&&!isset($pipes[1])&&!isset($pipes[2]))break;usleep(3000);
        }
        if($exit!==0||isset($pipes[1])||isset($pipes[2])||$offset!==strlen($input))$ok=false;
    }finally{if(!$ok||$exit===null)@proc_terminate($p,9);foreach($pipes as $f)if(is_resource($f))fclose($f);@proc_close($p);}
    return $ok?$out:null;
}
function crma14_ocr_languages(){return ['eng'=>'English','tam'=>'Tamil','hin'=>'Hindi','kan'=>'Kannada','tel'=>'Telugu','mal'=>'Malayalam'];}
function crma14_ocr_pdf($raw,$language){
    if(!crma14_ocr_supported()||!is_string($raw)||strlen($raw)>2000000||substr($raw,0,5)!=='%PDF-')throw new RuntimeException('OCR unavailable or invalid PDF');
    if(!isset(crma14_ocr_languages()[$language]))throw new RuntimeException('Invalid OCR language');
    $deadline=microtime(true)+25;$info=crma14_process(['/usr/bin/pdfinfo','-'],$raw,20000,min($deadline,microtime(true)+4));
    if(!is_string($info)||!preg_match('/^Pages:\s+([0-9]+)\s*$/m',$info,$m)||($pages=(int)$m[1])<1||$pages>5)throw new RuntimeException('OCR requires readable PDF of at most five pages; split larger scans');
    $result=[];
    for($i=1;$i<=$pages;$i++){
        $png=crma14_process(['/usr/bin/pdftoppm','-f',(string)$i,'-l',(string)$i,'-scale-to','1800','-singlefile','-png','-'],$raw,12000000,min($deadline,microtime(true)+6));
        if(!is_string($png)||substr($png,0,8)!=="\x89PNG\r\n\x1a\n")throw new RuntimeException('PDF rasterization failed or timed out');
        $text=crma14_process(['/usr/bin/tesseract','stdin','stdout','-l',$language==='eng'?'eng':'eng+'.$language,'--psm','3'],$png,262144,min($deadline,microtime(true)+8));
        if(!is_string($text)||trim($text)==='')throw new RuntimeException('OCR page unreadable, language data missing, or timeout');
        $result[]='Page '.$i."\n".trim($text);
    }
    return crma116_text(implode("\n\n",$result));
}
function crma14_ocr_document($id,$revision,$language){
    global $wpdb;if(!current_user_can('manage_options')||!crma_limit('owner-ocr:'.get_current_user_id(),10,3600))return false;
    $table=crma_table('documents');$row=$wpdb->get_row($wpdb->prepare("SELECT body FROM $table WHERE id=%d",$id));
    if(!$row||!hash_equals(hash('sha256',$row->body),$revision))return false;
    $doc=crma_doc_decode(crma_decrypt($row->body));if(($doc['extension']??'')!=='pdf')return false;$raw=base64_decode($doc['original']??'',true);
    try{$text=crma14_ocr_pdf($raw,$language);}catch(Throwable $e){crma1212_source_notice($e instanceof RuntimeException?$e->getMessage().'. Existing text preserved.':'OCR failed. Existing text preserved.',$id);return false;}
    $doc['text']=$text;$updated=crma_encrypt(wp_json_encode($doc));
    if($wpdb->update($table,['body'=>$updated],['id'=>$id,'body'=>$row->body])!==1)return false;
    crma122_revoke_document($id);crma1212_source_notice('OCR completed. Review every price, number and table before approving the extracted text.',$id);return true;
}
function crma14_ocr_ui($id,$revision,$doc){
    if(($doc['extension']??'')!=='pdf'||empty($doc['original']))return;
    echo '<details><summary>OCR scanned PDF</summary><p>Local Tesseract and Poppler: '.(crma14_ocr_supported()?'available':'host tools unavailable').'. Up to five pages per file, 2 MB, 25-second limit. Language packs must be installed. OCR may misread numbers and tables; review before approval. Existing text remains intact on failure.</p>';
    if(crma14_ocr_supported()){crma_form('document_ocr');echo '<input type="hidden" name="id" value="'.(int)$id.'"><input type="hidden" name="revision" value="'.esc_attr($revision).'"><label>Document language <select name="ocr_language">';foreach(crma14_ocr_languages() as $k=>$v)echo '<option value="'.esc_attr($k).'">'.esc_html($v).'</option>';echo '</select></label>';crma_end('Extract scanned text');}echo '</details>';
}

// Background public Drive subscription. One folder listing OR one file download per tick.
// New/changed revisions are stored privately; old AI approvals are revoked after a confirmed new revision.
function crma14_sync_read($key){
    $raw=get_option($key,'');$d=is_string($raw)?json_decode(crma_decrypt($raw),true):null;return is_array($d)?$d:[];
}
function crma14_sync_write($key,$data){update_option($key,crma_encrypt(wp_json_encode($data)),false);}
function crma14_sync_save($url,$enabled,$category){
    if(!current_user_can('manage_options'))return false;
    if(!$enabled){delete_option('crma14_sync_config');delete_option('crma14_sync_state');wp_clear_scheduled_hook('crma14_drive_tick');return true;}
    $link=crma1212_drive_link($url);if(!$link)return false;
    $config=['link'=>$link,'category'=>crma_doc_category($category),'generation'=>wp_generate_uuid4()];
    crma14_sync_write('crma14_sync_config',$config);delete_option('crma14_sync_state');crma14_advanced_schedule();return true;
}
// Bounded manifest of observed public files. Only a completed, error-free folder
// scan can identify an absent listing; absence never revokes approval or deletes data.
function crma14_sync_manifest($files){
    $out=[];foreach((array)$files as $id=>$file){
        $path=is_array($file)?($file['path']??''):$file;
        if(!is_string($path)||$path==='')continue;
        $out[$id]=crma121_clip($path,600);if(count($out)>=120)break;
    }return $out;
}
function crma14_sync_reconcile(&$job){
    $current=crma14_sync_manifest($job['files']??[]);$known=crma14_sync_manifest($job['known_files']??[]);
    $incomplete=!empty($job['errors']);$job['scan_incomplete']=$incomplete;
    $missing=$incomplete?crma14_sync_manifest($job['missing_files']??[]):$known;
    // An observed file resolves an earlier warning even if other folders failed.
    $job['missing_files']=array_diff_key($missing,$current);
    // Preserve prior observations across retries; cap history independently from
    // the current scan cap and explicitly disclose incomplete manifest history.
    $all=$current+$known;$job['manifest_limited']=count($all)>120||!empty($job['manifest_limited']);
    $job['known_files']=array_slice($all,0,120,true);
}
function crma14_sync_new_job($config,$previous=[]){
    $l=$config['link'];$job=['generation'=>$config['generation'],'phase'=>$l['kind']==='folder'?'scan':'import','queue'=>[],'visited'=>[],'files'=>[],'errors'=>[],'imports'=>[],'imported'=>0,'unchanged'=>0,'category'=>$config['category'],'started'=>time()];
    if($l['kind']==='folder'){
        $job['queue'][]=['id'=>$l['id'],'key'=>$l['key'],'path'=>'Watched folder','depth'=>0];
        if(($previous['generation']??'')===$config['generation']&&($previous['phase']??'')==='done'){
            // Older saved jobs do not include manifests. Seed from their observed
            // files, not an unrelated subscription or a guessed full listing.
            $job['known_files']=crma14_sync_manifest($previous['known_files']??$previous['files']??[]);
            $job['missing_files']=crma14_sync_manifest($previous['missing_files']??[]);
            $job['manifest_limited']=!empty($previous['manifest_limited']);
        }
    }
    else{$job['files'][$l['id']]=['id'=>$l['id'],'key'=>$l['key'],'kind'=>$l['kind'],'name'=>'Watched file','path'=>'Watched file','status'=>'Ready'];$job['imports'][]=$l['id'];}
    return $job;
}
function crma14_sync_store($payload,$config){
    global $wpdb;
    if(!current_user_can('manage_options')&&(!function_exists('wp_doing_cron')||!wp_doing_cron()))return 'cancelled';
    // This function is only reached via the owner-authorized subscription worker.
    // No privileged general-purpose import bypass; scope is the current public subscription.
    if(($payload['source']??'')!=='google_drive'||($payload['drive_mode']??'')!=='public'||crma14_sync_read('crma14_sync_config')!==$config)return 'cancelled';
    $table=crma_table('documents');$id=$payload['source_id'];$digest=$payload['modified'];
    $title=sanitize_text_field(substr($payload['name'],0,150)).' [Drive '.substr(hash('sha256',$id.$digest),0,12).']';
    $prior=$wpdb->get_row($wpdb->prepare("SELECT id,body FROM $table WHERE title=%s LIMIT 1",$title));
    // Preserve approved manual text if a source's actual bytes are unchanged (including renamed imports).
    $approved=get_option('crma121_approved_docs',[]);foreach(array_slice((array)$approved,0,100,true) as $doc_id=>$rev){
        $body=$wpdb->get_var($wpdb->prepare("SELECT body FROM $table WHERE id=%d",(int)$doc_id));
        if(!is_string($body)||!is_string($rev)||!hash_equals($rev,hash('sha256',$body)))continue;
        $d=crma_doc_decode(crma_decrypt($body));if(($d['source_id']??'')===$id&&($d['source']??'')==='google_drive'&&($d['original']??'')===$payload['original']){crma122_revoke_drive_versions($id,(int)$doc_id);return 'unchanged';}
    }
    if(crma14_sync_read('crma14_sync_config')!==$config)return 'cancelled';
    if($prior){$d=crma_doc_decode(crma_decrypt($prior->body));if(($d['source_id']??'')===$id&&($d['original']??'')===$payload['original']){crma122_revoke_drive_versions($id,(int)$prior->id);return 'unchanged';}}
    // Separate record; never overwrite manually edited text or auto-approve new facts.
    if(!$wpdb->insert($table,['title'=>$title,'body'=>crma_encrypt(wp_json_encode($payload)),'created'=>time()]))return 'failed';
    crma122_revoke_drive_versions($id,(int)$wpdb->insert_id);
    return 'stored';
}
function crma14_drive_sync_step(){
    if(!current_user_can('manage_options')&&(!function_exists('wp_doing_cron')||!wp_doing_cron()))return false;
    $config=crma14_sync_read('crma14_sync_config');if(empty($config['link'])||empty($config['generation']))return false;
    $lock=crma14_lock('crma14_sync_lock');if(!$lock)return false;
    try{
        $job=crma14_sync_read('crma14_sync_state');if(($job['generation']??'')!==$config['generation'])$job=crma14_sync_new_job($config);
        if(($job['phase']??'')==='done'){if(time()-($job['finished']??0)<86400)return true;$job=crma14_sync_new_job($config,$job);}
        if($job['phase']==='scan'){
            crma1214_drive_job_scan($job);
            if($job['phase']==='review'){crma14_sync_reconcile($job);$job['imports']=array_keys($job['files']);$job['phase']='import';}
        }elseif($job['phase']==='import'){
            if($job['imports']){
                $id=array_shift($job['imports']);$file=$job['files'][$id];
                $link=['id'=>$id,'key'=>$file['key'],'kind'=>$file['kind']];
                $r=crma1213_public_get(crma1213_public_url($link),2000000);
                $payload=$r?crma1213_public_payload($link,$r,$job['category']):null;
                $status=$payload?crma14_sync_store($payload,$config):'failed';
                $job['files'][$id]['status']=$status;
                if($status==='stored')$job['imported']++;elseif($status==='unchanged')$job['unchanged']++;else $job['errors'][]='Could not refresh '.$file['path'].'; previous data retained.';
            }
            if(!$job['imports']){$job['phase']='done';$job['finished']=time();}
        }
        if(crma14_sync_read('crma14_sync_config')!==$config)return false;
        $job['last']=time();$job['errors']=array_slice($job['errors'],-40);crma14_sync_write('crma14_sync_state',$job);return true;
    }finally{crma14_unlock('crma14_sync_lock',$lock);}
}
function crma14_advanced_schedule(){
    if(get_option('crma14_embedding_enabled',[])&&!wp_next_scheduled('crma14_index_tick'))wp_schedule_event(time()+60,'crma14_five_minutes','crma14_index_tick');
    if(get_option('crma14_sync_config','')&&!wp_next_scheduled('crma14_drive_tick'))wp_schedule_event(time()+60,'crma14_five_minutes','crma14_drive_tick');
}
add_filter('cron_schedules',function($s){$s['crma14_five_minutes']=['interval'=>300,'display'=>'Every five minutes (CRM Agent)'];return $s;});
add_action('crma14_index_tick','crma14_index_step');
add_action('crma14_drive_tick','crma14_drive_sync_step');
add_action('admin_init','crma14_advanced_schedule');
function crma14_sync_ui(){
    $cfg=crma14_sync_read('crma14_sync_config');$job=crma14_sync_read('crma14_sync_state');$link=$cfg['link']??null;$url=$link?crma1213_link_for($link['id'],$link['key'],$link['kind']):'';
    echo '<section class="crma-card"><h3>Automatic public Drive sync</h3><p>Watch one public file or nested folder. A new scan starts a day after the previous scan completes; each WP-Cron tick processes one folder or file (normally every five minutes, with site traffic or server cron). Newly found or modified documents remain private until reviewed. Missing/unreadable files are reported; a failed download does not delete existing data. No Drive API key required.</p>';
    crma_form('drive_watch');crma_field('drive_url','Public folder or file sharing link',$url,'url');crma_category_field($cfg['category']??'other');
    echo '<label><input type="checkbox" name="enabled" '.checked((bool)$link,true,false).'> Enable background sync</label>';crma_end('Save Drive subscription');
    if($link){echo '<p>Phase: '.esc_html($job['phase']??'Waiting').' · '.count($job['visited']??[]).' folders checked · '.(int)($job['imported']??0).' new or updated private references · '.(int)($job['unchanged']??0).' unchanged · '.count($job['imports']??[]).' remaining.</p>';if(!empty($job['last']))echo '<p>Last step: '.esc_html(gmdate('Y-m-d H:i:s',(int)$job['last'])).' UTC</p>'; $next=wp_next_scheduled('crma14_drive_tick');echo '<p>Next scheduled step: '.($next?esc_html(gmdate('Y-m-d H:i:s',$next).' UTC'):'Not scheduled').'</p>';
        if(!empty($job['scan_incomplete']))echo '<p>Folder scan incomplete; no new missing-file conclusions were made. Previous data retained.</p>';
        if(!empty($job['manifest_limited']))echo '<p>Historical file tracking reached its 120-file limit; missing-file reporting may be incomplete.</p>';
        $missing=(array)($job['missing_files']??[]);if($missing){echo '<p>'.count($missing).' previously visible files are missing from a completed folder listing; existing references and approvals retained for owner review.</p><ul>';foreach(array_slice($missing,0,20,true) as $path)echo '<li>'.esc_html($path).'</li>';echo '</ul>';if(count($missing)>20)echo '<p>Showing the first 20 missing files.</p>';}
        foreach((array)($job['errors']??[]) as $e)echo '<p>'.esc_html($e).'</p>';crma_form('drive_watch_step');crma_end('Run next sync step');
    }echo '</section>';
}

// Owner-entered multilingual evaluation cases, one real model turn per action.
function crma14_eval_parse($raw){
    if(!is_string($raw)||strlen($raw)>20000||!preg_match('//u',$raw))return null;$out=[];
    foreach(preg_split('/\r\n|\n|\r/',$raw) as $line){if(trim($line)==='')continue;$f=explode("\t",$line,5);if(count($f)!==5||count($out)>=20)return null;
        [$language,$script,$id,$expected,$question]=array_map('trim',$f);
        if($language===''||strlen($language)>80||!preg_match('/^[A-Za-z][A-Za-z_]{0,35}$/D',$script)||@preg_match('/\p{'.$script.'}/u','a')===false||!preg_match('/^(?:0|[1-9][0-9]{0,17})$/D',$id)||strlen($expected)>600||$question===''||strlen($question)>2000)return null;
        $out[]=['language'=>$language,'script'=>$script,'doc'=>(int)$id,'expected'=>$expected,'question'=>$question];
    }return $out?:null;
}
function crma14_eval_key(){return 'crma14_eval_suite_'.get_current_user_id();}
function crma14_eval_save($raw){
    if(!current_user_can('manage_options'))return false;$cases=crma14_eval_parse($raw);if(!$cases)return false;
    $cfg=crma_cfg();$id=crma_active_provider($cfg);$state=crma122_chat_state($cfg);if(empty($state['external_ai']))return false;
    crma14_sync_write(crma14_eval_key(),['cases'=>$cases,'results'=>[],'provider'=>$id,'finger'=>crma118_fingerprint($id)]);return true;
}
function crma14_eval_score($case,$report){
    $answer=$report['answer']??null;$text=is_string($answer)?$answer:'';foreach((array)($report['excerpts']??[]) as $e)$text.="\n".($e['text']??'');
    $citation=$case['doc']===0&&empty($report['sources'])&&is_string($answer);foreach((array)($report['sources']??[]) as $id)if(is_string($id)&&preg_match('/^d'.$case['doc'].'p[0-9]+$/D',$id))$citation=true;
    $script=is_string($answer)&&crma1211_script_matches($answer,$case['script']);
    $phrase=$case['expected']===''?null:strpos($text,$case['expected'])!==false;
    return ['citation'=>$citation,'script'=>$script,'phrase'=>$phrase,'pass'=>$citation&&$script&&$phrase!==false,'answer'=>$answer,'sources'=>$report['sources']??[],'ms'=>(int)($report['ms']??0),'calls'=>(int)($report['calls']??0),'detail'=>$report['detail']??'No response'];
}
function crma14_eval_next(){
    if(!current_user_can('manage_options'))return false;$key=crma14_eval_key();$suite=crma14_sync_read($key);
    $i=count($suite['results']??[]);$case=$suite['cases'][$i]??null;$cfg=crma_cfg();$id=crma_active_provider($cfg);
    if(!$case||($suite['provider']??'')!==$id||!hash_equals((string)($suite['finger']??''),crma118_fingerprint($id)))return false;
    $lock=crma14_lock('crma14_eval_lock_'.get_current_user_id());if(!$lock)return false;
    try{
        if(crma14_sync_read($key)!==$suite)return false;
        delete_transient('crma14eval_'.get_current_user_id());
        $history=[];foreach(array_slice($suite['results'],max(0,$i-3),3,true) as $n=>$previous){
            $history[]=['role'=>'user','text'=>crma121_redact($suite['cases'][$n]['question'])];
            if(is_string($previous['answer']??null))$history[]=['role'=>'assistant','text'=>crma121_redact($previous['answer'])];
        }
        crma1214_test_knowledge($case['question'],$case['doc'],$history);
        $raw=get_transient('crma14eval_'.get_current_user_id());$report=is_string($raw)?json_decode(crma_decrypt($raw),true):null;if(!is_array($report)||crma14_sync_read($key)!==$suite)return false;
        $suite['results'][]=crma14_eval_score($case,$report);crma14_sync_write($key,$suite);return true;
    }finally{crma14_unlock('crma14_eval_lock_'.get_current_user_id(),$lock);}
}
function crma14_eval_ui(){
    $suite=crma14_sync_read(crma14_eval_key());$cases=$suite['cases']??[];$results=$suite['results']??[];
    echo '<section class="crma-card"><h2>Multilingual knowledge benchmark</h2><p>Enter up to 20 real test questions as tab-separated rows: language label, expected Unicode script, approved document ID (0 for expected no citation), optional exact evidence phrase, question. Cases run in sequence with recent test conversation history to exercise switches and follow-ups. Include English, Tamil, Tanglish (Latin), Hindi and Hinglish (Latin), plus other languages your customers use. The benchmark checks cited document, writing script and exact phrase where supplied; a human must still verify meaning and conversational language. Uses quota; no customer chats are created.</p>';
    crma_form('eval_save');crma_area('cases','Tab-separated test cases');crma_end('Save new test set');
    if($cases){echo '<p>'.count($results).' / '.count($cases).' cases run. '.count(array_filter($results,function($r){return !empty($r['pass']);})).' automated checks passed.</p>';if($results){$ms=array_column($results,'ms');echo '<p>Median '.crma1214_percentile($ms,0.5).' ms · p95 '.crma1214_percentile($ms,0.95).' ms.</p>';}
        foreach($results as $i=>$r){$c=$cases[$i];echo '<details><summary>'.esc_html($c['language'].' — '.($r['pass']?'Checks passed':'Review required')).'</summary><p>'.esc_html($c['question']).'</p><p>'.esc_html($r['answer']??$r['detail']).'</p><p>Expected document: '.($r['citation']?'Matched':'Not matched').' · Script: '.($r['script']?'Matched':'Not matched').' · Exact phrase: '.($r['phrase']===null?'Not specified':($r['phrase']?'Matched':'Not matched')).' · '.(int)$r['ms'].' ms</p></details>';}
        if(count($results)<count($cases)){crma_form('eval_next');crma_end('Run next test case');}
        crma_form('eval_clear');crma_end('Clear saved evaluation');
    }echo '</section>';
}
