'use strict';
const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync(__dirname+'/../assets/front.js','utf8');
const helper=source.slice(source.indexOf('async function chatConfig()'),source.indexOf('function ask('));
const els={};let hasButton=false;const $=s=>s==='.crma-consent-continue'&&!hasButton?null:els[s]??(els[s]={hidden:true,checked:false,textContent:'',focus(){}});
let queue=[],calls=[],statusText='';
const state={provider:'gemini',label:'Google Gemini',external_ai:true,policy:'storage-ai-gemini-v2',privacy_url:'https://example.test/privacy'};
const ctx={ $,URL,location:{href:'https://example.test/'},status:s=>statusText=s,api:async(path,body)=>{calls.push([path,body]);if(!queue.length)throw Error('unexpected request');return queue.shift();}};
vm.createContext(ctx);vm.runInContext('let liveConfig=null,token="",externalConsent=false,resume=null,consentConfirmed=false;'+helper+';globalThis.t={ensure,reset:()=>{liveConfig=null;token="";externalConsent=false;},consent:()=>externalConsent,confirm:()=>{consentConfirmed=true;}}',ctx);
let n=0;function ck(x,label){assert.ok(x,label);console.log('PASS '+label);n++;}
(async()=>{
 ck(!source.includes('crma-engine-status')&&!source.includes('AI response ·'),'visitor engine labels removed');
 ck(!fs.readFileSync(__dirname+'/../frontend.php','utf8').includes('crma-engine-status'),'no engine status markup');
 queue=[state];ck(await ctx.t.ensure()===false,'first request awaits visitor acknowledgement');ck(calls[0][0]==='chat_config'&&!$('.crma-ai-choice').hidden,'fresh provider config overrides cached markup');
 $('.crma-accept').checked=true;queue=[state,{token:'session',external_ai:true,provider:'gemini'}];ck(await ctx.t.ensure()===true,'authorized start');ck(calls.at(-1)[1].external_provider==='gemini'&&calls.at(-1)[1].external_policy===state.policy&&ctx.t.consent(),'selected provider consent submitted');
 ctx.t.reset();$('.crma-accept').checked=false;queue=[state];await ctx.t.ensure();$('.crma-accept').checked=true;$('.crma-local-only').checked=true;queue=[state,{token:'session',external_ai:false,provider:'gemini'}];await ctx.t.ensure();ck(calls.at(-1)[1].external_ai===false&&!ctx.t.consent(),'local-only honored');
 ctx.t.reset();$('.crma-accept').checked=false;queue=[state];await ctx.t.ensure();$('.crma-accept').checked=true;queue=[{...state,provider:'openai',label:'OpenAI',policy:'storage-ai-openai-v2'}];ck(await ctx.t.ensure()===false&&!$('.crma-accept').checked,'provider change requires fresh consent');ck(calls.at(-1)[0]==='chat_config','no session started under stale consent');
 ctx.t.reset();hasButton=true;$('.crma-accept').checked=true;$('.crma-local-only').checked=true;queue=[state];ck(await ctx.t.ensure()===false,'checkbox alone never submits when explicit continue exists');ctx.t.confirm();queue=[state,{token:'session',external_ai:false,provider:'gemini'}];ck(await ctx.t.ensure()===true&&!ctx.t.consent(),'explicit continue respects local-only');
 console.log(n+' checks passed');
})().catch(e=>{console.error(e);process.exitCode=1});
