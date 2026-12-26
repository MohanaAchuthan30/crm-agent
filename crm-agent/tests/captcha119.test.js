'use strict';
const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync(__dirname+'/../assets/front.js','utf8');
const helper=source.slice(source.indexOf('let captchaScript;'),source.indexOf('function init(root)'));
const render=source.slice(source.indexOf('function prepareCaptcha('),source.indexOf('function auth('));
let scripts=[],renders=[],resets=[],n=0;
const context={window:{},root:{dataset:{captchaSitekey:''}},document:{createElement(){return {remove(){}}},head:{append(s){scripts.push(s);}}},setTimeout(){return 1;},clearTimeout(){},status(){},$:()=>({})};
vm.createContext(context);
vm.runInContext('let captchaWidget=null,captchaToken="",captchaLoading=null,captchaAction="crma_otp";'+helper+render+';globalThis.test={prepareCaptcha,resetCaptcha,token:()=>captchaToken}',context);
function check(v,label){assert.ok(v,label);console.log('PASS '+label);n++;}
(async()=>{
 await context.test.prepareCaptcha();check(scripts.length===0,'disabled CAPTCHA never loads external script');
 context.root.dataset.captchaSitekey='synthetic-site-key';
 const first=context.test.prepareCaptcha(),second=context.test.prepareCaptcha();
 check(first===second,'parallel render requests reuse pending promise');
 check(scripts.length===1,'one external script requested');
 check(scripts[0].src==='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit','fixed official HTTPS loader');
 context.window.turnstile={render(box,opts){renders.push(opts);return 0;},reset(id){resets.push(id);}};
 scripts[0].onload();await first;
 check(renders.length===1,'one widget rendered');
 check(renders[0].action==='crma_otp','server action matches widget');
 check(renders[0].sitekey==='synthetic-site-key','public site key passed');
 renders[0].callback('token');check(context.test.token()==='token','challenge token saved');
 renders[0]['expired-callback']();check(context.test.token()==='','expired token cleared');
 renders[0].callback('next');context.test.resetCaptcha();check(context.test.token()==='','token cleared on reset');
 check(resets.length===1&&resets[0]===0,'widget reset supports ID zero');
 await context.test.prepareCaptcha();check(renders.length===1,'existing widget never recreated');
 console.log(n+' checks passed');
})().catch(e=>{console.error(e);process.exit(1)});
