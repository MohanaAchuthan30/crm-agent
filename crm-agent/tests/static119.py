from pathlib import Path
from pygments import lex
from pygments.lexers import PhpLexer
from pygments.token import Punctuation,Error
import zipfile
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
'captcha action and hostname validation':"($data['action'] ?? '') === 'crma_otp'" in s and "=== $hostname" in s,
'captcha replay claim':"INSERT IGNORE INTO $table" in s and "crma119_claim_captcha($token)" in s,
'captcha gate server wired':"crma119_captcha_ok($r->get_param('captcha_token'))" in c,
'front sends token':"captcha_token:captchaToken" in j and "data-captcha-sitekey" in f,
'activation cron':"crma_install(); crma119_schedule();" in b,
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
'version 1.2.7':"Version: 1.2.7" in b,
'portable author credit':"Author: Mohana Achuthan" in b,
'current site title read from WordPress':"get_bloginfo('name','raw')" in (p/'agent121.php').read_text(),
'no change in schema':"const CRMA_SCHEMA=1" in c,
'no public engine labels': 'crma-engine-status' not in f and 'crma-engine-status' not in j,
'admin identity derived from encrypted transcript': 'function crma127_session_labels' in (p/'knowledge116.php').read_text() and 'Shared business' in (p/'knowledge116.php').read_text(),
'Unicode number guard': "preg_match('/\\p{N}/u',$reply)" in (p/'agent121.php').read_text(),
'fixture generation complete':len(list((p/'tests/fixtures').iterdir()))>=22,
'staging runner guarded':"CRMA119_DISPOSABLE" in (p/'tests/wp-staging119.php').read_text(),
}
for name,value in checks.items():
    assert value,name
    print('PASS',name)
print(len(checks),'static checks passed')
