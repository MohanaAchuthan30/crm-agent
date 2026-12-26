'use strict';
const fs=require('fs'),assert=require('assert/strict'),{chromium}=require('playwright');
const dir=__dirname+'/..',front=fs.readFileSync(dir+'/frontend.php','utf8'),css=fs.readFileSync(dir+'/assets/front.css','utf8'),js=fs.readFileSync(dir+'/assets/front.js','utf8');
const inner=front.slice(front.indexOf('<div class="crma-panel"'),front.indexOf('</section><?php return'))
 .replace(/<\?php if\(\$appearance\['avatar_id'\][\s\S]*?<\?php endif;\?>/,'✦')
 .replace(/<\?php echo in_array[\s\S]*?\?>/,'')
 .replace(/<\?php echo esc_html\(\$appearance\['assistant_name'\][\s\S]*?\?>/g,'CRM Agent')
 .replace(/<\?php echo esc_html\(\$appearance\['subtitle'\][\s\S]*?\?>/,'Business consultation')
 .replace(/<\?php echo esc_attr\(\$appearance\['placeholder'\][\s\S]*?\?>/,'Type a message…')
 .replace(/<\?php echo esc_html\(\$appearance\['send_label'\][\s\S]*?\?>/,'Send')
 .replace(/<\?php esc_html_e\("([^"]+)","crm-agent"\); \?>/g,'$1')
 .replace(/<\?php echo esc_url\(get_privacy_policy_url[\s\S]*?\?>/,'/privacy');
assert(!inner.includes('<?php'),'fixture must be fully rendered');
let count=0;function pass(msg){console.log('PASS '+msg);count++;}
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||undefined,args:['--no-sandbox']});
 try{
 for(const [width,height] of [[1440,900],[768,1024],[390,844],[360,800]]){
  const page=await browser.newPage({viewport:{width,height}});let calls=[],errors=[],verified=false;
  page.on('pageerror',e=>errors.push(e.message));
  await page.route('https://widget.test/**',async route=>{
   const url=new URL(route.request().url());if(url.pathname==='/'){return route.fulfill({contentType:'text/html; charset=utf-8',body:'<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:16px;background:#202936}'+css+'</style></head><body><section class="crma-widget crma-consultation" data-crma-version="1.2.11" data-api="https://widget.test/api/" data-mode="consultation" data-quick="1" style="--crma-color:#79c7e4;--crma-on-color:#102030">'+inner+'</section><script>'+js+'</script></body></html>'});}
   if(route.request().method()!=='POST')return route.fulfill({status:404,body:''});
   const path=url.pathname.split('/').pop(),body=route.request().postDataJSON();calls.push({path,body,token:route.request().headers()['x-crma-session']});
   let data={},status=200;
   if(path==='chat_config')data={provider:'gemini',external_ai:true,policy:'storage-ai-gemini-v3',version:'1.2.11',privacy_url:'/privacy'};
   else if(path==='start'){assert.equal(body.notice_action,'continue-v1');assert.equal(body.external_ai,true);data={token:'synthetic',external_ai:true};}
   else if(path==='chat'){if(body.message==='fail')data={answer:null,route:'provider_error'};else data={answer:'Synthetic provider response — '+body.message,route:'ai',next_action:body.message==='Show existing quote'?'recover':null};}
   else if(path==='guided'){data={route:'ai',answer:{recover:'Email verification required to view private records.',enquiry:'Business name',business:'Business description',detail:'Approximate budget (INR)',budget:'Select services',auth_enquiry:'Email verification required to save enquiry.'}[body.kind]};}
   else if(path==='otp'){assert.equal(body.email,'test@example.test');data={message:'If delivery is available, a verification code will arrive by email.'};}
   else if(path==='verify'){if(body.code!=='12345678'){status=400;data={message:'Invalid verification code.'};}else {verified=true;data={token:'rotated',verified:true};}}
   else if(path==='private'){assert(verified);assert.equal(route.request().headers()['x-crma-session'],'rotated');data={quotes:[{id:1,amount:120000,scope:'Poster',status:'approved_unpaid'}],projects:[{id:3,title:'Cedar poster project',status:'Design review',quote_id:1,scope:'Approved poster scope'}],history:[],test_checkout:false};}
   else if(path==='catalogue')data={services:[{id:1,title:'Poster',price:120000,description:'Artwork'}]};
   else if(path==='requirements'){assert(verified);data={message:'Enquiry saved'};}
   return route.fulfill({status,contentType:'application/json',body:JSON.stringify(data)});
  });
  await page.goto('https://widget.test/');await page.locator('.crma-widget[data-crma-init="1"]').waitFor();
  const message=page.getByRole('textbox',{name:'Your message'}), submit=page.locator('.crma-message button[type=submit]');
  assert(await page.locator('.crma-quick').isHidden());assert(await page.locator('.crma-suggestion').isHidden());assert.equal(await page.locator('.crma-consent').count(),0);
  const solve=async m=>{await message.fill(m);await submit.click();};
  await solve('வணக்கம்');await page.getByText('Synthetic provider response — வணக்கம்',{exact:true}).waitFor();assert(await page.locator('.crma-quick').isHidden());assert(await page.locator('.crma-suggestion').isHidden());
  await solve('fail');await page.getByText('A response is unavailable. Please try again.',{exact:true}).waitFor();assert.equal(await page.locator('.crma-agent').count(),1);
  await solve('Show existing quote');await page.getByRole('textbox',{name:'Email address'}).waitFor();assert(await page.locator('.crma-suggestion').isHidden());assert(!calls.some(c=>c.path==='private'));
  assert(await message.isHidden());assert(await page.locator('.crma-options').isHidden());
  await page.getByRole('textbox',{name:'Email address'}).fill('test@example.test');await submit.click();
  const code=page.locator('.crma-private-input');await page.waitForFunction(()=>document.querySelector('.crma-private-input').type==='password');await code.fill('00000000');await submit.click();await page.getByText('Invalid verification code.',{exact:true}).waitFor();
  await code.fill('12345678');await submit.click();await page.getByText('Email verified.',{exact:true}).waitFor();try{await page.getByText('#1 — ₹1200.00',{exact:true}).waitFor({timeout:10000});}catch(error){console.error('Private record diagnostic:',JSON.stringify({records:await page.locator('.crma-records').innerText(),status:await page.locator('.crma-status').innerText(),charset:await page.evaluate(()=>document.characterSet),requests:calls.map(c=>c.path),pageErrors:errors}));throw error;}
  await page.getByText('Cedar poster project',{exact:true}).waitFor();await page.getByText('Design review',{exact:true}).waitFor();assert(!(await page.locator('.crma-history').innerText()).includes('Cedar poster project'));
  await solve('Show existing quote');await page.getByText('Cedar poster project',{exact:true}).waitFor();assert(await message.isVisible());assert.equal(calls.filter(c=>c.path==='otp').length,1);
  assert(!(await page.locator('.crma-history').innerText()).includes('12345678'));assert(!calls.some(c=>c.path==='chat'&&/12345678|test@example.test/.test(c.body.message)));
  assert(await message.isVisible());await page.getByRole('button',{name:'Conversation options'}).click();await page.getByRole('button',{name:'Discuss my requirements'}).click();
  await page.getByText('Business name',{exact:true}).waitFor();await solve('Cedar');await page.getByText('Business description',{exact:true}).waitFor();await solve('Poster project');await page.getByText('Approximate budget (INR)',{exact:true}).waitFor();await solve('5000');await page.getByText('Select services',{exact:true}).waitFor();
  await page.locator('.crma-services input').check();await page.getByRole('button',{name:'Save enquiry'}).click();await page.getByText('Enquiry saved',{exact:true}).waitFor();assert(await message.isVisible());
  const bounds=await page.evaluate(()=>{const p=document.querySelector('.crma-panel').getBoundingClientRect(),c=document.querySelector('.crma-composer').getBoundingClientRect();return {w:document.documentElement.scrollWidth,p:p.right,c:c.right,h:innerWidth};});assert(bounds.w<=width&&bounds.p<=width&&bounds.c<=width,JSON.stringify(bounds));
  await page.getByRole('button',{name:'End chat',exact:true}).click();await page.getByText('Chat ended.',{exact:true}).waitFor();assert.equal(await page.locator('.crma-history').innerText(),'');assert(await page.locator('.crma-records').isHidden());assert.equal(errors.length,0,errors.join(';'));
  pass(width+'×'+height+' first chat, failure, AI action, inline OTP, wrong code, private records, enquiry, logout and layout');await page.close();
 }
 }finally{await browser.close();}
 console.log(count+' responsive journey suites passed (mock API, no real customer data or payment)');
})().catch(e=>{console.error(e);process.exit(1)});
