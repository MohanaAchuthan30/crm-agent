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
function init(root){if(root.dataset.crmaInit)return;root.dataset.crmaInit='1';const $=s=>root.querySelector(s);let liveConfig=null,externalConsent=false,token='',busy=false,verified=false,step='',purpose='',pending=null;let captchaWidget=null,captchaToken='',captchaLoading=null;const initial=$('.crma-history').textContent.trim();let resume=null,consentConfirmed=false;const status=s=>{$('.crma-status').textContent=s;};const say=(role,text)=>{const p=make('p',text);p.className='crma-msg crma-'+role;$('.crma-history').append(p);const content=$('.crma-content');content.scrollTop=content.scrollHeight;};
const local=root.dataset.localAi==='1'&&window.CRMA_LocalAI?window.CRMA_LocalAI.create():null;
// Never prompt visitors to activate AI or download a model. Only use an already available browser model.
// Initialisation is deliberately independent of chat busy state; the native engine remains immediately available.
let localGeneration=0;
async function prepareLocal(){const generation=++localGeneration;if(!local)return;try{const a=await local.availability();if(generation!==localGeneration||a!=='available')return;await local.enable();}catch{/* Native knowledge fallback stays available. */}}
void prepareLocal();
async function api(path,body={}){const u=new URL(root.dataset.api,location.href);if(u.origin!==location.origin)throw Error('CRM endpoint must use the current website.');if(u.searchParams.has('rest_route'))u.searchParams.set('rest_route',u.searchParams.get('rest_route').replace(/\/$/,'')+'/'+path);else u.pathname=u.pathname.replace(/\/$/,'')+'/'+path;const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),45000);try{const res=await fetch(u,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{'Content-Type':'application/json','X-CRMA-Session':token},body:JSON.stringify(body)});const data=await res.json();if(!res.ok){const err=Error(data.message||'Request failed.');err.status=res.status;throw err;}return data;}finally{clearTimeout(timeout);}}
async function run(fn){if(busy)return;busy=true;root.setAttribute('aria-busy','true');try{await fn();}catch(e){status(e.name==='AbortError'?'Request timed out. Check status before retrying.':(e.status===401?'Session expired. Select End chat and start a new conversation.':e.message||'Request unavailable.'));}finally{busy=false;root.removeAttribute('aria-busy');}}
function button(label,fn,dest){const b=make('button',label);b.type='button';b.addEventListener('click',()=>run(fn));dest.append(b);return b;}
const money=n=>'₹'+(Number(n)/100).toFixed(2);
async function refresh(){const d=await api('private');const dest=$('.crma-records');dest.replaceChildren();dest.append(make('h4','Your quotations'));for(const q of d.quotes){const card=make('div');card.className='crma-card';card.append(make('strong','#'+q.id+' — '+money(q.amount)),make('p',q.scope),make('p',q.status));const id=Number(q.id);if(q.status==='approved_unpaid'){const label=make('label');const cb=make('input');cb.type='checkbox';label.append(cb,document.createTextNode(' I accept this quotation, including its scope and terms.'));card.append(label);button('Accept quotation',async()=>{if(!cb.checked){status('Please confirm the quotation first.');return;}await api('accept',{quote_id:id,accept:true});await refresh();},card);}if(q.status==='accepted_unpaid'&&d.test_checkout){button('Pay in Razorpay test mode',async()=>{const pay=await api('checkout',{quote_id:id});if(pay.status!=='checkout_ready'){status('Payment state: '+pay.status+'. Check status before retrying.');await refresh();return;}const R=await razorpay();const checkout=new R({key:pay.key,amount:pay.amount,currency:pay.currency,order_id:pay.order_id,name:'CRM Agent test booking',description:'Test payment only',handler:async response=>{await run(async()=>{const result=await api('payment_verify',{quote_id:id,order_id:response.razorpay_order_id,payment_id:response.razorpay_payment_id,signature:response.razorpay_signature});status('Test payment: '+result.status);await refresh();});},modal:{ondismiss:()=>status('Checkout closed. Check payment status before retrying.')}});checkout.on('payment.failed',()=>status('Test payment not completed. Check status before retrying.'));checkout.open();},card);button('Check test payment status',async()=>{const result=await api('payment_status',{quote_id:id});status('Test payment: '+result.status);await refresh();},card);}dest.append(card);}if(!d.quotes.length)dest.append(make('p','No quotations yet.'));dest.append(make('h4','Your projects'));for(const p of d.projects)dest.append(make('p',p.title+' — '+p.status));if(!d.projects.length)dest.append(make('p','No eligible paid projects.'));if(purpose==='recover'){ $('.crma-history').replaceChildren();for(const m of d.history)say(m.role==='user'?'user':'agent',m.body); }}
async function catalogue(){const data=await api('catalogue');const dest=$('.crma-services');dest.replaceChildren();for(const s of data.services){const lab=make('label');const input=make('input');input.type='checkbox';input.value=s.id;lab.append(input,document.createTextNode(' '+s.title+' — '+money(s.price)));dest.append(lab,make('small',s.description));}if(!data.services.length)dest.append(make('p','No approved catalogue items yet.'));}
function enquiry(){const ids=Array.from(root.querySelectorAll('.crma-services input:checked'),x=>Number(x.value));const value=$('.crma-budget').value.trim();if(!/^\d{1,8}(\.\d{1,2})?$/.test(value))throw Error('Enter a valid budget in rupees.');return {service_ids:ids,budget:Math.round(Number(value)*100),business:$('.crma-business').value,detail:$('.crma-detail').value,fixed_scope:$('.crma-fixed-scope').checked};}
const launch=$('.crma-launch');if(launch)launch.addEventListener('click',()=>{const p=$('.crma-panel');p.hidden=!p.hidden;launch.setAttribute('aria-expanded',String(!p.hidden));});
async function chatConfig(){
 const d=await api('chat_config');
 if(typeof root!=='undefined'&&root.dataset.crmaVersion&&d.version!==root.dataset.crmaVersion)throw Error('The chat widget is out of date. Refresh this page or ask the site owner to clear the website cache.');
 if(typeof d.provider!=='string'||typeof d.external_ai!=='boolean')throw Error('Unable to check current chat settings. Please refresh.');
 liveConfig=d;
 const choice=$('.crma-ai-choice'),disclosure=$('.crma-provider-disclosure');
 choice.hidden=!d.external_ai;
 const privacy=$('.crma-privacy-link');if(privacy&&typeof d.privacy_url==='string'){try{const u=new URL(d.privacy_url,location.href);if(u.protocol==='https:'||u.protocol==='http:')privacy.href=u.href;}catch{}}
 disclosure.textContent=d.external_ai?'The selected AI provider ('+d.label+') processes service questions, relevant redacted recent messages and approved business knowledge excerpts. Choose local-only chat to opt out.':'';
 return d;
}
function showEngine(d){
 const el=$('.crma-engine-status');if(!el)return;
 if(d.engine&&d.engine!=='native'&&d.engine!=='browser'){el.textContent='AI response · '+(liveConfig?.label||d.engine);}
 else if(d.route==='provider_error'||d.route==='rate_limited'){el.textContent='AI temporarily unavailable · local reply';}
 else if(d.route==='activation_required'){el.textContent='Local reply · AI not activated';}
 else if(d.route==='provider_changed'||d.route==='consent_required'){el.textContent='AI settings changed · end chat and start again';}
 else if(d.engine==='browser'){el.textContent='Browser knowledge response';}
 else {el.textContent='Local knowledge response';}
 el.hidden=false;
}
async function ensure(next=null){
 if(token)return true;
 if(!liveConfig)await chatConfig();
 if(!$('.crma-accept').checked||($('.crma-consent-continue')&&!consentConfirmed)){resume=next;$('.crma-consent').hidden=false;status('Please review the privacy information to continue.');$('.crma-accept').focus();return false;}
 // Verify configuration again immediately before submitting consent. Never send the message to a different provider.
 const before=liveConfig;const current=await chatConfig();
 if(before.provider!==current.provider||before.external_ai!==current.external_ai||before.policy!==current.policy){
   $('.crma-accept').checked=false;if(typeof consentConfirmed!=='undefined')consentConfirmed=false;$('.crma-local-only').checked=false;resume=next;$('.crma-consent').hidden=false;status('Chat settings changed. Please review the updated privacy information.');return false;
 }
 externalConsent=current.external_ai&&!$('.crma-local-only').checked;
 let d;try{d=await api('start',{consent:true,external_ai:externalConsent,external_provider:current.provider,external_policy:current.policy});}
 catch(e){liveConfig=null;$('.crma-accept').checked=false;$('.crma-consent').hidden=true;throw e;}
 token=d.token;externalConsent=d.external_ai===true;$('.crma-active').hidden=false;$('.crma-consent').hidden=true;$('.crma-logout').hidden=false;return true;
}
function ask(text,next){step=next;say('agent',text);}
function prepareCaptcha(){
  if(!root.dataset.captchaSitekey||captchaWidget!==null)return Promise.resolve();
  if(!captchaLoading)captchaLoading=captchaApi().then(turnstile=>{
    const box=$('.crma-captcha');if(!box)throw Error('Security check unavailable.');
    captchaWidget=turnstile.render(box,{sitekey:root.dataset.captchaSitekey,action:'crma_otp',size:box.clientWidth>0&&box.clientWidth<300?'compact':'flexible',callback:value=>{captchaToken=value;},'expired-callback':()=>{captchaToken='';},'error-callback':()=>{captchaToken='';status('Security check unavailable. Please retry.');}});
  }).finally(()=>{captchaLoading=null;});
  return captchaLoading;
}
function resetCaptcha(){captchaToken='';if(captchaWidget!==null&&window.turnstile){try{window.turnstile.reset(captchaWidget);}catch{}}}
function auth(why,reply){purpose=why;step='';$('.crma-auth').hidden=false;$('.crma-code-step').hidden=true;say('agent',reply);$('.crma-email').focus();if(root.dataset.captchaSitekey)void prepareCaptcha().catch(e=>status(e.message));}
async function guided(kind,message=''){const d=await api('guided',{kind,message});return d.answer;}
async function intent(kind){if(!await ensure(()=>run(()=>intent(kind))))return;status('');$('.crma-quick').hidden=false;const reply=await guided(kind);if(kind==='recover'){say('user','My quotations & projects');if(verified){purpose='recover';await refresh();}else auth('recover',reply);return;}if(kind==='services'){say('user','Explore services');say('agent',reply);return;}if(kind==='enquiry'){say('user','Discuss my requirements');$('.crma-discovery').hidden=true;ask(reply,'business');}}
const consentButton=$('.crma-consent-continue');
function continueConsent(){if(!$('.crma-accept').checked){status('Please acknowledge the privacy information first.');return;}consentConfirmed=true;status('');const next=resume;resume=null;if(next)setTimeout(next,0);}
$('.crma-accept').addEventListener('change',()=>{consentConfirmed=false;if(!consentButton&&$('.crma-accept').checked)continueConsent();});
if(consentButton)consentButton.addEventListener('click',continueConsent);
root.querySelectorAll('[data-intent]').forEach(b=>b.addEventListener('click',()=>run(()=>intent(b.dataset.intent))));
$('.crma-message textarea').addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();$('.crma-message').requestSubmit();}});
$('.crma-message').addEventListener('submit',e=>{e.preventDefault();run(async()=>{const t=$('.crma-message textarea'),m=t.value.trim();if(!m||!await ensure(()=>$('.crma-message').requestSubmit()))return;status('');const norm=m.toLowerCase().replace(/[.!?]+$/,'').trim();if(step==='business'){const reply=await guided('business',m);say('user',m);$('.crma-business').value=m.slice(0,200);t.value='';ask(reply,'detail');return;}if(step==='detail'){const reply=await guided('detail',m);say('user',m);$('.crma-detail').value=m.slice(0,1800);t.value='';ask(reply,'budget');return;}if(step==='budget'){const v=m.replace(/[₹,\s]/g,'');if(!/^\d{1,8}(\.\d{1,2})?$/.test(v)){say('agent','Please enter a budget as a number, for example 50000.');return;}const reply=await guided('budget',v);say('user',m);$('.crma-budget').value=v;t.value='';step='';await catalogue();$('.crma-discovery').hidden=false;say('agent',reply);return;}if(/^(my quotations( & projects)?|track (my )?project|recover (my )?quotation|payment status|previous chat)$/.test(norm)){t.value='';await intent('recover');return;}if(/^(discuss my requirements|tell us your requirements|request (a )?quote|need (a )?quotation|get (a )?quote)$/.test(norm)){t.value='';await intent('enquiry');return;}if(!externalConsent&&/^(explore services|what services do you offer|what do you do|services)$/.test(norm)){t.value='';await intent('services');return;}let localId=null;if(!externalConsent&&local?.ready()){try{const q=await api('local_questions');localId=await local.match(m,q.questions);}catch{/* Fall back to server exact matching. */}}status('Thinking…');try{const d=await api('chat',{message:m,external_ai:externalConsent,external_provider:liveConfig?.provider||root.dataset.provider,local_faq_id:localId});say('user',m);if(t.value.trim()===m)t.value='';say('agent',d.answer);showEngine(d);status('');}catch(e){throw e;}$('.crma-quick').hidden=false;});});
$('.crma-otp').addEventListener('click',()=>run(async()=>{const field=$('.crma-email');if(!field.value||!field.checkValidity()){status('Enter a valid email address.');return;}if(root.dataset.captchaSitekey){await prepareCaptcha();if(!captchaToken){status('Complete the security check before requesting a code.');return;}}let d;try{d=await api('otp',{email:field.value,captcha_token:captchaToken});}finally{resetCaptcha();}status(d.message);$('.crma-code-step').hidden=false;$('.crma-code').focus();}));
$('.crma-verify').addEventListener('click',()=>run(async()=>{const d=await api('verify',{email:$('.crma-email').value,code:$('.crma-code').value,name:$('.crma-name').value,phone:$('.crma-phone').value});token=d.token;verified=true;$('.crma-code').value='';$('.crma-auth').hidden=true;$('.crma-private').hidden=false;status('Email verified.');if(pending){const req=pending;try{const result=await api('requirements',req);pending=null;say('agent',result.message);$('.crma-discovery').hidden=true;}catch(e){$('.crma-discovery').hidden=false;throw e;}}await refresh();}));
$('.crma-private').addEventListener('click',()=>run(async()=>{await refresh();status('Private records refreshed.');}));
$('.crma-recommend').addEventListener('click',()=>run(async()=>{const d=await api('recommend',enquiry());const dest=$('.crma-estimate');dest.textContent='Selected services: '+money(d.total)+' — '+(d.within_budget?'within budget':'above budget')+'. This is an estimate, not an accepted quotation.';}));
$('.crma-submit-enquiry').addEventListener('click',()=>run(async()=>{const req=enquiry();if(!req.service_ids.length){status('Select at least one service.');return;}if(!verified){const reply=await guided('auth_enquiry');pending=req;auth('enquiry',reply);return;}const d=await api('requirements',req);say('agent',d.message);$('.crma-discovery').hidden=true;await refresh();}));
$('.crma-logout').addEventListener('click',()=>run(async()=>{try{await api('logout');}finally{localGeneration++;local?.reset();void prepareLocal();resetCaptcha();token='';verified=false;$('.crma-active').hidden=true;$('.crma-logout').hidden=true;step='';purpose='';pending=null;resume=null;$('.crma-quick').hidden=false;$('.crma-consent').hidden=true;$('.crma-accept').checked=false;$('.crma-fixed-scope').checked=false;externalConsent=false;consentConfirmed=false;liveConfig=null;if($('.crma-engine-status'))$('.crma-engine-status').hidden=true;if($('.crma-local-only'))$('.crma-local-only').checked=false;$('.crma-auth').hidden=true;$('.crma-code-step').hidden=true;$('.crma-discovery').hidden=true;$('.crma-private').hidden=true;$('.crma-history').replaceChildren();say('agent',initial);$('.crma-records').replaceChildren();$('.crma-services').replaceChildren();$('.crma-estimate').textContent='';for(const el of root.querySelectorAll('input:not([type=checkbox]),textarea'))el.value='';status('Local session ended.');}}));}
function parentVisible(w){for(let e=w.parentElement;e;e=e.parentElement){const c=getComputedStyle(e);if(e.hidden||c.display==='none'||c.visibility==='hidden')return false;}return true;}
function scan(){const widgets=Array.from(document.querySelectorAll('.crma-widget'));const editor=document.body?.classList.contains('elementor-editor-active')||document.body?.classList.contains('elementor-editor-preview');if(editor){widgets.forEach(w=>{w.hidden=false;init(w);});return;}const visible=widgets.filter(parentVisible);const active=visible.find(w=>w.dataset.crmaInit==='1'&&!w.hidden);const primary=active||visible.find(w=>['consultation','lead','tracking'].includes(w.dataset.mode))||visible[0];for(const w of widgets){if(w===primary){w.hidden=false;init(w);}else w.hidden=true;}}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',scan);else scan();let queued=false;function scheduleScan(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;scan();});}new MutationObserver(scheduleScan).observe(document.documentElement,{childList:true,subtree:true});window.addEventListener('resize',scheduleScan);})();
