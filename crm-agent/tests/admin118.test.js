'use strict';
const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
let n=0;function ck(test,label){assert.ok(test,label);console.log('PASS '+label);n++;}
function element(initial={}){return Object.assign({events:{},children:[],addEventListener(name,fn){this.events[name]=fn;},appendChild(c){this.children.push(c);}},initial);}
const forms=['ai118_profile','ai118_test','ai118_activate','ai118_remove','document_replace','delete_document','document_edit'].map(task=>element({task,querySelector(){return {value:task};}}));
const list=element({textContent:''}),zone=element({querySelector(){return list;}}),input=element({files:[],validation:'',closest(){return zone;},setCustomValidity(msg){this.validation=msg;},dispatchEvent(e){this.events[e.type](e);}});
const panel=element({dataset:{integration:'ai'},querySelectorAll(){return forms;}}),root=element({querySelector(){return panel;},querySelectorAll(sel){return sel==='form'?forms:[input];}});
const context={document:{querySelector(){return root;},createElement(){return element();}},window:{confirm(){return false;}},Event:class{constructor(type){this.type=type;}}};
vm.runInNewContext(fs.readFileSync(__dirname+'/../assets/admin.js','utf8'),context);
ck(forms.every(f=>f.children.length===1&&f.children[0].name==='integration'&&f.children[0].value==='ai'),'integration routing appended to every form');
ck(!forms[0].events.submit,'save profile not blocked');
ck(!forms[1].events.submit,'test profile not blocked');
ck(!forms[2].events.submit,'activate not blocked');
for(const f of forms.slice(3,6)){let cancelled=false;f.events.submit({preventDefault(){cancelled=true;}});ck(cancelled,'cancel protects '+f.task);}
ck(!forms[6].events.submit,'normal edit does not get destructive guard');
for(const f of forms.slice(3,6)){context.window.confirm=()=>true;let cancelled=false;f.events.submit({preventDefault(){cancelled=true;}});ck(!cancelled,'confirm permits '+f.task);}
input.files=[{name:'valid.pdf',size:2000000}];input.events.change();ck(input.validation==='','valid boundary accepted');ck(list.textContent.includes('valid.pdf'),'selected file list updated');
input.files=[{name:'large.pdf',size:2000001}];input.events.change();ck(input.validation!=='','oversized file blocked');
input.files=Array.from({length:6},(_,i)=>({name:i+'.txt',size:1}));input.events.change();ck(input.validation!=='','six files blocked');
input.files=Array.from({length:4},(_,i)=>({name:i+'.txt',size:1600000}));input.events.change();ck(input.validation!=='','combined oversized selection blocked');
zone.events.drop({preventDefault(){},dataTransfer:{files:[{name:'replacement.csv',size:100}]}});ck(input.validation==='','drop triggers validation');ck(list.textContent.includes('replacement.csv'),'drop updates list');
console.log(n+' checks passed');
