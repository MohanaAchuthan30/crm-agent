from pathlib import Path
from pygments import lex
from pygments.lexers import PhpLexer
from pygments.token import Punctuation,Error
import zipfile, re
p=Path(__file__).resolve().parent.parent
count=0
for f in sorted(p.rglob('*.php')):
    stack=[]
    for tok,val in lex(f.read_text(),PhpLexer()):
        assert tok not in Error,(f,val)
        if tok in Punctuation:
            for c in val:
                if c in '([{':stack.append(c)
                elif c in ')]}':assert stack and stack.pop()=={')':'(',']':'[','}':'{'}[c],(f,c)
    assert not stack,(f,stack)
    count+=1
print('PASS lexical token/delimiter checks (not PHP lint):',count)
c=(p/'core.php').read_text();s=(p/'security119.php').read_text();a=(p/'admin.php').read_text();m=(p/'maintenance.php').read_text();r=(p/'privacy119.php').read_text();b=(p/'crm-agent.php').read_text();f=(p/'frontend.php').read_text();j=(p/'assets/front.js').read_text()
checks={
'old shared email attempt keys removed':"'verify:'.$h" not in c and "'otp-mail:'.$h" not in c,
'request/verify session-scoped limits':"crma119_otp_allowed('request',$s,$h)" in c.replace(' ','') or "crma119_otp_allowed('request', $s, $hash)" in c,
'verify call wired':"crma119_otp_allowed('verify', $s, $hash)" in c,
'OTP query scoped to session':"WHERE email_hash=%s AND session_id=%d AND code_hash=%s" in c,
'verification race 409':"session already changed. Start again if needed.', 409" in c,
'start IP allowance 120':"crma119_ip('start',120)" in c,
'proxy default fail closed':"if (!crma119_trusted($peer, $ranges)) return $peer;" in s,
'right-left chain traversal':'array_reverse($chain)' in s,
'CIDR zero rejected':'$bits < 1' in s,
'trusted configuration saved':"update_option('crma119_trusted_proxies'" in s,
'captcha verify endpoint exact':'https://challenges.cloudflare.com/turnstile/v0/siteverify' in s,
'captcha success strict':"($data['success'] ?? false) === true" in s,
'captcha action and hostname validation':"($data['action'] ?? '') === $action" in s and "=== $hostname" in s,
'captcha replay claim':"INSERT IGNORE INTO $table" in s and "crma119_claim_captcha($token)" in s,
'captcha gate server wired':"crma119_captcha_ok($r->get_param('captcha_token'))" in c,
'front sends token':"captcha_token:captchaToken" in j and "data-captcha-sitekey" in f,
'activation cron':"crma14_install_site()" in b and "crma119_schedule();" in b,
'deactivation cron':"wp_clear_scheduled_hook('crma119_daily_cleanup')" in b,
'daily cleanup limited tables':"['otp', 'limits', 'sessions']" in s and "DELETE FROM $table WHERE expires<=%d LIMIT 1000" in s,
'manual cleanup wiring':"case 'cleanup':$page='security';$ok=crma119_cleanup()" in a,
'privacy hooks':"'wp_privacy_personal_data_exporters'" in r and "'wp_privacy_personal_data_erasers'" in r,
'privacy erasure transactional':"START TRANSACTION" in r and "COMMIT" in r and "ROLLBACK" in r,
'privacy customer scoping':"WHERE customer=%d" in r and "email_hash=%s" in r,
'privacy erasure protects commercial records':"['quotes','payments','projects']" in r and "if (!$retain)" in r,
'privacy requires widgets disabled':"get_option('crma_enabled', '0') === '1'" in r,
'submenu valid parent':"add_submenu_page('crm-agent'" in a and "add_submenu_page(''" not in a,
'refused backup uses 4xx':"['response'=>403]" in m and "['response'=>409]" in m,
'refused download uses 404':"wp_die('Document not found.','',['response'=>404])" in m,
'backup includes profile and CAPTCHA options':"'crma118_profiles'" in m and "'crma119_captcha_secret'" in m,
'plugin header and runtime version agree': bool(re.search(r'^ \* Version: (\d+\.\d+\.\d+)\s*$', b, re.M)) and ("const CRMA_VERSION = '"+re.search(r'^ \* Version: (\d+\.\d+\.\d+)\s*$', b, re.M).group(1)+"';") in b,
'long conversation prompt uses nowdoc': bool(re.search(r"function crma121_prompt\(\)\{\s*return <<<'CRMA_CONVERSATION_PROMPT'\n[^\0]+?\nCRMA_CONVERSATION_PROMPT;\n\}", (p/'agent121.php').read_text())),
'portable author credit':"Author: Mohana Achuthan" in b,
'current site title read from WordPress':"get_bloginfo('name','raw')" in (p/'agent121.php').read_text(),
'no change in schema':"const CRMA_SCHEMA=1" in c,
'obsolete native answer functions removed': not any('function '+name+'(' in (p/'knowledge116.php').read_text() for name in ['crma116_match','crma116_service_reply','crma116_context']),
'no scripted conversational fallback': 'crma123_fallback' not in c and 'crma123_fallback' not in (p/'agent121.php').read_text() and 'crma121_local_document' not in c,
'no placeholder agent greeting': 'crma-msg crma-agent' not in f,
'only validated AI text enters agent bubble': j.count("say('agent',")==1 and "d.route==='ai'" in j,
'no public engine labels': 'crma-engine-status' not in f and 'crma-engine-status' not in j,
'admin identity derived from encrypted transcript': 'function crma128_session_labels' in (p/'knowledge116.php').read_text() and 'Shared business' in (p/'knowledge116.php').read_text(),
'Unicode number guard': "preg_match('/\\p{Sc}/u',$reply)" in (p/'agent121.php').read_text(),
'no manual language or semantic maps': not any(name in (p/'agent121.php').read_text()+(p/'knowledge116.php').read_text() for name in ['crma127_concepts','crma127_lang','crma127_followup','crma127_local_scope','crma127_identity','crma123_social','crma123_retrieval_tokens','crma116_tokens','crma121_blocked']),
'no legacy canned settings': not any(name in c+a for name in ["'greeting'=>","'fallback'=>","crma_area('greeting'","crma_area('fallback'"]),
'no typed intent shortcuts': 'const norm=m.toLowerCase()' not in j and 'await chatReply(m,textarea)' in j,
'fixture generation complete':len(list((p/'tests/fixtures').iterdir()))>=22,
'live chat uses bounded provider pipeline': '$answer=crma1214_generate(' in c,
'language profile and final render use nowdocs': all(("<<<'"+name+"'") in (p/'agent121.php').read_text() for name in ['CRMA_LOCALE_PROFILE','CRMA_LOCALE_RENDER']),
'language pipeline mock is included in existing CI': 'agent1211.test.php' in (p/'tests/agent121.test.php').read_text(),
'language renderer revalidates original citations': "crma121_parse(wp_json_encode($envelope),$packet['sources']" in (p/'agent121.php').read_text(),
'public Drive default': 'value="public"' in (p/'sources.php').read_text() and "?'authenticated':'public'" in a,
'public Drive anonymous transport': "function crma1213_public_get" in (p/'sources.php').read_text() and "'redirection'=>0" in (p/'sources.php').read_text(),
'public refresh mode preserved': "$d['drive_mode']??'auto'" in (p/'sources.php').read_text(),
'public source revision content digest': "'modified'=>'sha256:'.hash('sha256',$raw)" in (p/'sources.php').read_text(),
'fast route mock wired into CI': 'agent1214.test.php' in (p.parent/'.github/workflows/release.yml').read_text(),
'approved digest verified before cached retrieval': "SHA2(body,256) AS revision" in (p/'agent1214.php').read_text() and "hash_equals($approved[$r->id]" in (p/'agent1214.php').read_text(),
'bounded owner knowledge eval': "case 'knowledge_live_test'" in a and "crma1214_test_knowledge_ui()" in (p/'workspace.php').read_text(),
'measured latency percentiles': "crma1214_percentile($ms,0.95)" in (p/'agent1214.php').read_text(),
'same-version advanced runtime loaded': "require_once __DIR__.'/advanced1214.php'" in b,
'semantic route uses bounded provider query': 'crma14_embeddings($semantic' in (p/'agent1214.php').read_text() and "$stats['calls']++" in (p/'agent1214.php').read_text(),
'semantic endpoint scoped to selected supported provider': 'gemini-embedding-001:batchEmbedContents' in (p/'advanced1214.php').read_text() and 'https://api.openai.com/v1/embeddings' in (p/'advanced1214.php').read_text(),
'background sync uses cron and owner-controlled subscription': "wp_schedule_event(time()+60,'crma14_five_minutes','crma14_drive_tick')" in (p/'advanced1214.php').read_text() and "case 'drive_watch'" in a,
'background sync does not approve new files': 'crma122_revoke_drive_versions($id,(int)$wpdb->insert_id)' in (p/'advanced1214.php').read_text() and 'crma121_doc_approval(' not in (p/'advanced1214.php').read_text(),
'OCR uses resource-limited local binaries': "'/usr/bin/prlimit'" in (p/'advanced1214.php').read_text() and "'/usr/bin/tesseract','stdin','stdout'" in (p/'advanced1214.php').read_text(),
'multilingual benchmark current conversation history': 'crma1214_test_knowledge($case' in (p/'advanced1214.php').read_text() and "$history[]=['role'=>'user'" in (p/'advanced1214.php').read_text(),
'advanced cron clears on deactivation': "wp_clear_scheduled_hook('crma14_index_tick')" in b and "wp_clear_scheduled_hook('crma14_drive_tick')" in b,
'mandatory OTP challenge': 'if (!crma14_captcha_ready())' in c,
'network and recipient budgets': all(k in s for k in ['qa-ai-ip:','qa-mail-recipient-hour:','qa-mail-recipient-day:','qa-mail-site-day']),
'authenticated resume': "case 'resume'" in c and 'sessionStorage' in j,
'retention bounded': "['messages','events','consents']" in s,
'start challenge only when available': 'crma14_captcha_ready()&&crma14_start_required()' in c,
'retention explicit opt-in': "'retention_enabled'=>!empty" in s and "if($retention['retention_enabled'])" in s,
'verified budget reserve': 'qa-ai-anonymous' in s and 'qa-ai-customer:' in s,
'guided provider path': 'crma_provider_call($cfg,$prompt,$input' in (p/'knowledge116.php').read_text() and 'guideBubble' in j,
'joiners stripped for domain scan': '\\x{200C}\\x{200D}' in (p/'agent121.php').read_text(),
'staging runner guarded':"CRMA119_DISPOSABLE" in (p/'tests/wp-staging119.php').read_text(),
'unified knowledge navigation single entry point': (p/'workspace.php').read_text().count('aria-label="Knowledge sections"')==1 and "if($current==='knowledge'){crma_knowledge_navigation($page);}" in (p/'workspace.php').read_text(),
'unified library bounded pagination': 'UNION ALL' in (p/'workspace.php').read_text() and 'LIMIT 10 OFFSET' in (p/'workspace.php').read_text() and 'CRMA_CATALOGUE_AI_LIMIT' in (p/'workspace.php').read_text(),
'public catalogue cursor and exact ID retrieval': 'WHERE id>%d ORDER BY id LIMIT 101' in c and 'function crma_selected_bundle(' in c,
'office text growth bounded before append': 'strlen($text)+strlen($separator)+strlen($part)>CRMA116_MAX_TEXT_BYTES' in (p/'knowledge116.php').read_text(),
'Drive missing files not silently hidden': 'crma14_sync_reconcile($job)' in (p/'advanced1214.php').read_text() and "['missing_files']" in (p/'workspace.php').read_text(),
'backup export reauthentication': 'function crma_backup_reauth(' in m and 'confirm_password' in m,
'SMTP destination-bound credentials': 'crma_smtp_destination' in (p/'integrations.php').read_text() and 'crma-smtp-v1:' in (p/'integrations.php').read_text(),

}
for name,value in checks.items():
    assert value,name
    print('PASS',name)
print(len(checks),'static checks passed')
