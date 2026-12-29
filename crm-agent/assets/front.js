(()=>{'use strict';
const make=(tag,text)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;return el;};
let checkoutScript;
function razorpay(){if(window.Razorpay)return Promise.resolve(window.Razorpay);if(!checkoutScript)checkoutScript=new Promise((resolve,reject)=>{const s=document.createElement('script');s.src='https://checkout.razorpay.com/v1/checkout.js';s.async=true;s.onload=()=>window.Razorpay?resolve(window.Razorpay):reject(Error('Checkout unavailable.'));s.onerror=()=>{s.remove();checkoutScript=null;reject(Error('Checkout unavailable.'));};document.head.append(s);});return checkoutScript;}
// Load Turnstile only when a visitor opens email verification, not on page load.
let captchaScript;
function captchaApi(){
  if(window.turnstile)return Promise.resolve(window.turnstile);
  if(!captchaScript)captchaScript=new Promise((resolve,reject)=>{
    const script=document.createElement('script');
    script.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
    script.async=true;script.defer=true;
    const timer=setTimeout(()=>{script.remove();captchaScript=null;reject(Error('Security check did not load. Please retry.'));},15000);
    script.onload=()=>{clearTimeout(timer);if(window.turnstile)resolve(window.turnstile);else{captchaScript=null;reject(Error('Security check unavailable.'));}};
    script.onerror=()=>{clearTimeout(timer);script.remove();captchaScript=null;reject(Error('Security check unavailable.'));};
    document.head.append(script);
  });
  return captchaScript;
}
function init(root){if(root.dataset.crmaInit)return;root.dataset.crmaInit='1';const $=s=>root.querySelector(s);let liveConfig=null,externalConsent=false,token='',busy=false,verified=false,step='',purpose='',pending=null;let captchaWidget=null,captchaToken='',captchaLoading=null,captchaAction='crma_otp';let email='',draft='',savedRequest=false;const input=$('.crma-private-input'),textarea=$('.crma-message textarea'),send=$('.crma-send-label'),normalSend=send.textContent,normalPlaceholder=textarea.placeholder;const status=s=>{$('.crma-status').textContent=s;};const scroll=()=>{const c=$('.crma-content');c.scrollTop=c.scrollHeight;};const say=(role,text)=>{const p=make('p',text);p.className='crma-msg crma-'+role;$('.crma-empty').hidden=true;$('.crma-history').append(p);scroll();return p;};
async function api(path,body={}){const u=new URL(root.dataset.api,location.href);if(u.origin!==location.origin)throw Error('CRM endpoint must use the current website.');if(u.searchParams.has('rest_route'))u.searchParams.set('rest_route',u.searchParams.get('rest_route').replace(/\/$/,'')+'/'+path);else u.pathname=u.pathname.replace(/\/$/,'')+'/'+path;const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),45000);try{const res=await fetch(u,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{'Content-Type':'application/json','X-CRMA-Session':token},body:JSON.stringify(body)});const data=await res.json();if(!res.ok){const err=Error(data.message||'Request failed.');err.status=res.status;err.code=data.code;throw err;}return data;}finally{clearTimeout(timeout);}}
const storageKey='crma-session-v2:'+root.dataset.api;
let restorePending=false;
function saveToken(value){token=value;if(!value)restorePending=false;try{if(value)sessionStorage.setItem(storageKey,value);else sessionStorage.removeItem(storageKey);}catch{}}
function savedToken(){try{const t=sessionStorage.getItem(storageKey);return /^[a-f0-9]{64}$/.test(t||'')?t:'';}catch{return '';}}
async function restoreSession(){
 const saved=token||savedToken();if(!saved)return false;
 saveToken(saved);restorePending=true;let resumeAttempted=false;status('Restoring chat…');
 try{
   await chatConfig();resumeAttempted=true;const d=await api('resume');
   if(!d||typeof d.verified!=='boolean'||typeof d.external_ai!=='boolean'||!Array.isArray(d.history))throw Error('Invalid resume response.');
   verified=d.verified===true;externalConsent=d.external_ai===true;
   $('.crma-history').replaceChildren();for(const row of (Array.isArray(d.history)?d.history:[]))if(['user','agent','system'].includes(row.role)&&typeof row.body==='string')say(row.role,row.body);
   restorePending=false;$('.crma-active').hidden=false;$('.crma-logout').hidden=false;status('');return true;
 }catch(e){
   verified=false;externalConsent=false;
   if(resumeAttempted&&e.status===401&&e.code==='crma_error'){
     saveToken('');$('.crma-active').hidden=true;$('.crma-logout').hidden=true;status('Chat session expired. Send again to start a new conversation.');
   }else{
     // A temporary outage must never discard the opaque session token or permit a new start.
     $('.crma-logout').hidden=false;status('Could not restore chat. Send again to retry, or reload this page. Your existing session has been kept.');
   }
   return false;
 }
}
async function run(fn){if(busy)return;busy=true;root.setAttribute('aria-busy','true');$('.crma-message button').disabled=true;try{await fn();}catch(e){status(e.name==='AbortError'?'Request timed out. Check status before retrying.':(e.status===401?'Session expired. Select End chat and start a new conversation.':e.message||'Request unavailable.'));}finally{busy=false;root.removeAttribute('aria-busy');$('.crma-message button').disabled=false;}}
function button(label,fn,dest){const b=make('button',label);b.type='button';b.addEventListener('click',()=>run(fn));dest.append(b);return b;}
const money=n=>'₹'+(Number(n)/100).toFixed(2);
async function refresh(){const d=await api('private');const dest=$('.crma-records');dest.replaceChildren();dest.hidden=false;dest.append(make('h4','Your quotations'));for(const q of d.quotes){const card=make('div');card.className='crma-card';card.append(make('strong','#'+q.id+' — '+money(q.amount)),make('p',q.scope),make('p',q.status));const id=Number(q.id);if(q.status==='approved_unpaid'){const label=make('label');const cb=make('input');cb.type='checkbox';label.append(cb,document.createTextNode(' I accept this quotation, including its scope and terms.'));card.append(label);button('Accept quotation',async()=>{if(!cb.checked){status('Please confirm the quotation first.');return;}await api('accept',{quote_id:id,accept:true});await refresh();},card);}if(q.status==='accepted_unpaid'&&d.test_checkout){button('Pay in Razorpay test mode',async()=>{const pay=await api('checkout',{quote_id:id});if(pay.status!=='checkout_ready'){status('Payment state: '+pay.status+'. Check status before retrying.');await refresh();return;}const R=await razorpay();const checkout=new R({key:pay.key,amount:pay.amount,currency:pay.currency,order_id:pay.order_id,name:'CRM Agent test booking',description:'Test payment only',handler:async response=>{await run(async()=>{const result=await api('payment_verify',{quote_id:id,order_id:response.razorpay_order_id,payment_id:response.razorpay_payment_id,signature:response.razorpay_signature});status('Test payment: '+result.status);await refresh();});},modal:{ondismiss:()=>status('Checkout closed. Check payment status before retrying.')}});checkout.on('payment.failed',()=>status('Test payment not completed. Check status before retrying.'));checkout.open();},card);button('Check test payment status',async()=>{const result=await api('payment_status',{quote_id:id});status('Test payment: '+result.status);await refresh();},card);}dest.append(card);}if(!d.quotes.length)dest.append(make('p','No quotations yet.'));dest.append(make('h4','Your projects'));for(const p of d.projects){const card=make('div');card.className='crma-card';card.append(make('strong',p.title),make('p',p.status));if(p.quote_id)card.append(make('small','Quotation #'+p.quote_id));if(p.scope)card.append(make('p',p.scope));dest.append(card);}if(!d.projects.length)dest.append(make('p','No project records found.'));if(purpose==='recover'&&Array.isArray(d.history)&&d.history.length){const past=make('details');past.append(make('summary','Saved conversation history'));for(const m of d.history){if(m.role==='user'||m.role==='agent'){const p=make('p',m.body);p.className='crma-msg crma-'+m.role;past.append(p);}}dest.append(past);}scroll();}
async function catalogue(){
 const dest=$('.crma-services');
 const addPage=(data,cursor)=>{
   if(!Array.isArray(data.services))throw Error('Catalogue is unavailable. Please try again.');
   for(const s of data.services){const lab=make('label');const input=make('input');input.type='checkbox';input.value=s.id;lab.append(input,document.createTextNode(' '+s.title));dest.append(lab,make('small',s.description));}
   if(!cursor&&!data.services.length)dest.append(make('p','No approved catalogue items yet.'));
   if(Number.isSafeInteger(data.next_cursor)&&data.next_cursor>cursor){const more=button('Load more services',async()=>{
     more.disabled=true;try{const next=await api('catalogue',{cursor:data.next_cursor});if(!Array.isArray(next.services))throw Error('Catalogue is unavailable. Please try again.');more.remove();addPage(next,data.next_cursor);scroll();}catch(e){more.disabled=false;throw e;}
   },dest);}
 };
 const data=await api('catalogue',{cursor:0});if(!Array.isArray(data.services))throw Error('Catalogue is unavailable. Please try again.');dest.replaceChildren();addPage(data,0);
}
function enquiry(){const ids=Array.from(root.querySelectorAll('.crma-services input:checked'),x=>Number(x.value));const value=$('.crma-budget').value.trim();if(!/^\d{1,8}(\.\d{1,2})?$/.test(value))throw Error('Enter a valid budget in rupees.');return {service_ids:ids,budget:Math.round(Number(value)*100),business:$('.crma-business').value,detail:$('.crma-detail').value,fixed_scope:$('.crma-fixed-scope').checked};}
const launch=$('.crma-launch');if(launch)launch.addEventListener('click',()=>{const p=$('.crma-panel');p.hidden=!p.hidden;launch.setAttribute('aria-expanded',String(!p.hidden));});
async function chatConfig(){
 const d=await api('chat_config');
 if(typeof root!=='undefined'&&root.dataset.crmaVersion&&d.version!==root.dataset.crmaVersion)throw Error('The chat widget is out of date. Refresh this page or ask the site owner to clear the website cache.');
 if(typeof d.provider!=='string'||typeof d.external_ai!=='boolean')throw Error('Unable to check current chat settings. Please refresh.');
 liveConfig=d;if(typeof d.captcha_sitekey==='string')root.dataset.captchaSitekey=d.captcha_sitekey;
 
 const privacy=$('.crma-privacy-link');if(privacy&&typeof d.privacy_url==='string'){try{const u=new URL(d.privacy_url,location.href);if(u.protocol==='https:'||u.protocol==='http:')privacy.href=u.href;}catch{}}

 return d;
}
async function ensure(){
 if(restorePending)return await restoreSession();
 if(token)return true;
 const current=await chatConfig();
 externalConsent=current.external_ai;
 let d;try{d=await api('start',{notice_action:'continue-v1',external_ai:externalConsent,external_provider:current.provider,external_policy:current.policy,captcha_token:captchaAction==='crma_start'?captchaToken:''});}
 catch(e){if(e.code==='crma_start_challenge'){if(captchaAction==='crma_start'&&captchaToken)resetCaptcha();if(!root.dataset.captchaSitekey)throw e;$('.crma-captcha').hidden=false;await prepareCaptcha('crma_start');status('Complete the security check and send again.');return false;}throw e;}
 if(captchaAction==='crma_start'){resetCaptcha();$('.crma-captcha').hidden=true;}
 saveToken(d.token);externalConsent=d.external_ai===true;$('.crma-active').hidden=false;$('.crma-logout').hidden=false;return true;
}
function menu(open){$('.crma-quick').hidden=!open;$('.crma-options').setAttribute('aria-expanded',String(open));if(open)scroll();}
function setStep(next,caption=''){
 const wasPrivate=!input.hidden;step=next;
 const privateStep=['email','code'].includes(step);$('.crma-message').hidden=step==='selection';
 if(privateStep&&!wasPrivate){draft=textarea.value;textarea.value='';}
 textarea.hidden=privateStep;textarea.disabled=privateStep;textarea.required=!privateStep;
 input.hidden=!privateStep;input.disabled=!privateStep;input.required=privateStep;input.value='';
 if(privateStep){input.type=step==='email'?'email':'password';input.inputMode=step==='email'?'email':'numeric';input.maxLength=step==='email'?254:8;input.autocomplete=step==='email'?'email':'one-time-code';input.placeholder=step==='email'?'Your email address':'8-digit verification code';input.setAttribute('aria-label',step==='email'?'Email address':'Verification code');}
 else if(wasPrivate){textarea.value=draft;draft='';}
 textarea.placeholder=caption||normalPlaceholder;send.textContent=step==='email'?'Send code':step==='code'?'Verify':normalSend;$('.crma-message button').setAttribute('aria-label',step==='email'?'Send verification code':step==='code'?'Verify email':'Send message');
 $('.crma-flow-actions').hidden=!step;$('.crma-resend').hidden=step!=='code';$('.crma-change-email').hidden=step!=='code';$('.crma-options').hidden=!!step;
 $('.crma-captcha').hidden=!(step==='email'&&root.dataset.captchaSitekey);
 if(step){menu(false);$('.crma-suggestion').hidden=true;}
 if(step&&step!=='selection')(privateStep?input:textarea).focus();
}
function guideBubble(d){if(d&&typeof d.answer==='string')say(d.route==='ai'?'agent':'system',d.answer);}
function ask(d,next){guideBubble(d);setStep(next);}
function prepareCaptcha(action='crma_otp'){
  if(!root.dataset.captchaSitekey)return Promise.resolve();
  if(captchaWidget!==null&&captchaAction!==action){try{window.turnstile.remove(captchaWidget);}catch{}captchaWidget=null;captchaToken='';}
  if(captchaWidget!==null)return Promise.resolve();
  captchaAction=action;
  if(!captchaLoading)captchaLoading=captchaApi().then(turnstile=>{
    const box=$('.crma-captcha');if(!box)throw Error('Security check unavailable.');
    captchaWidget=turnstile.render(box,{sitekey:root.dataset.captchaSitekey,action:captchaAction,size:box.clientWidth>0&&box.clientWidth<300?'compact':'flexible',callback:value=>{captchaToken=value;},'expired-callback':()=>{captchaToken='';},'error-callback':()=>{captchaToken='';status('Security check unavailable. Please retry.');}});
  }).finally(()=>{captchaLoading=null;});
  return captchaLoading;
}
function resetCaptcha(){captchaToken='';if(captchaWidget!==null&&window.turnstile){try{window.turnstile.reset(captchaWidget);}catch{}}}
function auth(why,reply){purpose=why;email='';if(reply)guideBubble(reply);setStep('email');if(root.dataset.captchaSitekey)void prepareCaptcha().catch(e=>status(e.message));}
async function requestCode(address){
 if(liveConfig?.otp_enabled===false){status('Email verification is unavailable. Please contact the business.');return;}
 if(root.dataset.captchaSitekey){await prepareCaptcha();if(!captchaToken){status('Complete the security check before requesting a code.');return;}}
 let d;try{d=await api('otp',{email:address,captcha_token:captchaToken});}finally{resetCaptcha();}
 email=address;say('system',d.message);setStep('code');status('');
}
async function verifyCode(code){
 if(!/^\d{8}$/.test(code)){status('Enter the 8-digit code from your email.');return;}
 const d=await api('verify',{email,code,name:'',phone:''});saveToken(d.token);verified=true;email='';setStep('');say('system','Email verified.');
 if(pending){try{const result=await api('requirements',pending);pending=null;savedRequest=true;$('.crma-discovery').hidden=true;say('system',result.message);}catch(e){$('.crma-discovery').hidden=false;setStep('selection');throw e;}}
 await refresh();textarea.focus();
}
async function guided(kind,message=''){const d=await api('guided',{kind,message});if(typeof d.answer!=='string'||!d.answer.trim())throw Error('A response is unavailable. Please try again.');return d;}
// Only the validated response, including gated rates, enters the agent bubble.
async function chatReply(m,t=null){
 $('.crma-suggestion').hidden=true;$('.crma-records').hidden=true;status('Thinking…');
 const turn=say('user',m);if(t&&t.value.trim()===m)t.value='';
 let d;try{d=await api('chat',{message:m,external_ai:externalConsent,external_provider:liveConfig?.provider||root.dataset.provider});}catch(e){if(turn&&turn.remove)turn.remove();if(t&&!t.value)t.value=m;throw e;}
 if(typeof d.answer==='string'&&d.answer.trim()&&d.route==='ai'){
   say('agent',d.answer);
   status('');
 }else {status(['provider_changed','consent_required'].includes(d.route)?'Message saved. Chat settings changed. End chat and start again.':'Message saved, but a response is unavailable. Send a follow-up or try again as a new message.');}
 if(d.route==='ai'&&typeof d.answer==='string'&&d.answer.trim()&&d.next_action==='recover'){purpose='recover';if(verified)await refresh();else auth('recover','');return;}
 const suggestion=$('.crma-suggestion');if(suggestion){suggestion.replaceChildren();suggestion.hidden=true;
   if(d.route==='ai'&&typeof d.answer==='string'&&d.answer.trim()&&['services','enquiry'].includes(d.next_action)&&root.dataset.quick!=='0'){
     const labels={services:'Explore services',enquiry:'Discuss my requirements',recover:'My quotations & projects'};
     const b=make('button',labels[d.next_action]);b.type='button';b.addEventListener('click',()=>run(()=>intent(d.next_action)));suggestion.append(b);suggestion.hidden=false;
   }
 }
 scroll();
}
async function intent(kind){
 menu(false);$('.crma-suggestion').hidden=true;if(!await ensure())return;status('');$('.crma-records').hidden=true;
 if(kind==='services'){await chatReply('Explore services');return;}
 const reply=await guided(kind);
 if(kind==='recover'){say('user','My quotations & projects');if(verified){purpose='recover';await refresh();}else auth('recover',reply);return;}
 if(kind==='enquiry'){say('user','Discuss my requirements');$('.crma-discovery').hidden=true;$('.crma-estimate').textContent='';$('.crma-fixed-scope').checked=false;pending=null;savedRequest=false;ask(reply,'business');}
}
$('.crma-options').addEventListener('click',()=>menu($('.crma-quick').hidden));
root.querySelectorAll('[data-intent]').forEach(b=>b.addEventListener('click',()=>run(()=>intent(b.dataset.intent))));
textarea.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();$('.crma-message').requestSubmit();}});
$('.crma-message').addEventListener('submit',e=>{e.preventDefault();run(async()=>{
 status('');menu(false);
 if(step==='email'){if(!input.checkValidity()){status('Enter a valid email address.');return;}await requestCode(input.value.trim());return;}
 if(step==='code'){await verifyCode(input.value.trim());return;}
 if(step==='selection'){status('Select services and save your enquiry, or return to chat.');return;}
 const m=textarea.value.trim();if(!m)return;if(!token)status('Connecting…');if(!await ensure())return;
 if(step==='business'){const reply=await guided('business',m);say('user',m);$('.crma-business').value=m.slice(0,200);textarea.value='';ask(reply,'detail');return;}
 if(step==='detail'){const reply=await guided('detail',m);say('user',m);$('.crma-detail').value=m.slice(0,1800);textarea.value='';ask(reply,'budget');return;}
 if(step==='budget'){const v=m.replace(/[₹,\s]/g,'');if(!/^\d{1,8}(\.\d{1,2})?$/.test(v)){status('Enter a budget in rupees.');return;}const reply=await guided('budget',v);await catalogue();say('user',m);$('.crma-budget').value=v;textarea.value='';guideBubble(reply);setStep('selection');$('.crma-discovery').hidden=false;scroll();return;}
 await chatReply(m,textarea);
});});
$('.crma-resend').addEventListener('click',()=>run(async()=>{if(root.dataset.captchaSitekey){setStep('email');input.value=email;status('Complete the security check to resend.');await prepareCaptcha();}else await requestCode(email);}));
$('.crma-change-email').addEventListener('click',()=>run(async()=>{resetCaptcha();setStep('email');if(root.dataset.captchaSitekey)await prepareCaptcha();}));
$('.crma-cancel').addEventListener('click',()=>run(async()=>{pending=null;email='';resetCaptcha();$('.crma-discovery').hidden=true;setStep('');status('');textarea.focus();}));
$('.crma-submit-enquiry').addEventListener('click',()=>run(async()=>{if(savedRequest)return;const req=enquiry();if(!req.service_ids.length){status('Select at least one service.');return;}if(!verified){const reply=await guided('auth_enquiry');pending=req;$('.crma-discovery').hidden=true;auth('enquiry',reply);return;}const d=await api('requirements',req);savedRequest=true;say('system',d.message);$('.crma-discovery').hidden=true;setStep('');await refresh();}));
$('.crma-logout').addEventListener('click',()=>run(async()=>{try{await api('logout');}finally{resetCaptcha();saveToken('');verified=false;email='';pending=null;draft='';savedRequest=false;purpose='';setStep('');menu(false);externalConsent=false;liveConfig=null;$('.crma-active').hidden=true;$('.crma-logout').hidden=true;$('.crma-discovery').hidden=true;$('.crma-records').hidden=true;$('.crma-history').replaceChildren();$('.crma-records').replaceChildren();$('.crma-services').replaceChildren();$('.crma-estimate').textContent='';$('.crma-fixed-scope').checked=false;for(const el of root.querySelectorAll('input:not([type=checkbox]),textarea'))el.value='';$('.crma-empty').hidden=false;$('.crma-suggestion').hidden=true;status('Chat ended.');textarea.focus();}}));if(savedToken())void run(restoreSession);}
function parentVisible(w){for(let e=w.parentElement;e;e=e.parentElement){const c=getComputedStyle(e);if(e.hidden||c.display==='none'||c.visibility==='hidden')return false;}return true;}
function scan(){const widgets=Array.from(document.querySelectorAll('.crma-widget'));const editor=document.body?.classList.contains('elementor-editor-active')||document.body?.classList.contains('elementor-editor-preview');if(editor){widgets.forEach(w=>{w.hidden=false;init(w);});return;}const visible=widgets.filter(parentVisible);const active=visible.find(w=>w.dataset.crmaInit==='1'&&!w.hidden);const primary=active||visible.find(w=>['consultation','lead','tracking'].includes(w.dataset.mode))||visible[0];for(const w of widgets){if(w===primary){w.hidden=false;init(w);}else w.hidden=true;}}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',scan);else scan();let queued=false;function scheduleScan(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;scan();});}new MutationObserver(scheduleScan).observe(document.documentElement,{childList:true,subtree:true});window.addEventListener('resize',scheduleScan);})();
