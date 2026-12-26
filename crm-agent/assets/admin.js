(()=>{'use strict';const root=document.querySelector('.crma-workspace');if(!root)return;const panel=root.querySelector('[data-integration]');if(panel){panel.querySelectorAll('form').forEach(form=>{const input=document.createElement('input');input.type='hidden';input.name='integration';input.value=panel.dataset.integration;form.appendChild(input);});}root.querySelectorAll('input[type="file"][multiple]').forEach(input=>{const zone=input.closest('.crma-drop'),list=zone.querySelector('.crma-file-list');zone.addEventListener('dragover',event=>event.preventDefault());zone.addEventListener('drop',event=>{event.preventDefault();if(event.dataTransfer&&event.dataTransfer.files.length){input.files=event.dataTransfer.files;input.dispatchEvent(new Event('change'));}});input.addEventListener('change',()=>{const files=Array.from(input.files);const total=files.reduce((sum,f)=>sum+f.size,0);const bad=files.length>5||total>6000000||files.some(f=>f.size>2000000);input.setCustomValidity(bad?'Select at most five files, 2 MB each and 6 MB total.':'');list.textContent=bad?'File selection exceeds upload limits.':files.map(f=>f.name+' ('+Math.ceil(f.size/1024)+' KB)').join(' · ');});});root.querySelectorAll('form').forEach(form=>{const task=form.querySelector('[name="task"]');if(task&&['delete_document','delete_faq','delete_service','reset_test_order','document_replace','ai118_remove','ai118_legacy_remove'].includes(task.value))form.addEventListener('submit',event=>{if(!window.confirm('Confirm this action? It changes CRM records.'))event.preventDefault();});});})();
(()=>{'use strict';
const panel=document.querySelector('[data-drive-job]');if(!panel)return;
const $=s=>panel.querySelector(s), status=$('[data-drive-status]'),list=$('[data-drive-files]'),importButton=$('[data-drive-import]'),selectButton=$('[data-drive-select]');
let running=false,paused=false;
async function call(cmd,args={}){
 const p=new URLSearchParams({action:'crma1214_drive_job',nonce:panel.dataset.nonce,cmd});
 for(const [k,v] of Object.entries(args)){if(Array.isArray(v))v.forEach(x=>p.append(k+'[]',x));else p.set(k,v);}
 const res=await fetch(panel.dataset.endpoint,{method:'POST',credentials:'same-origin',body:p});
 const data=await res.json();if(!res.ok||!data.success)throw Error(data.data?.message||'Unable to process folder step.');return data.data;
}
function render(state){
 status.textContent='Folders scanned: '+state.folders+' · Remaining: '+state.remaining+' · Files found: '+state.files.length+' · Stored: '+state.imported+' · Failed / warnings: '+state.errors.length;
 if(state.phase==='scan'||state.phase==='import'){importButton.hidden=true;selectButton.hidden=true;return;}
 list.replaceChildren();
 if(state.files.length){
  const note=document.createElement('p');note.textContent='Select customer-facing files to store. Alternate formats of the same document may duplicate content; choose one unless the formats contain different information.';list.append(note);
  for(const f of state.files){const p=document.createElement('p'),label=document.createElement('label'),box=document.createElement('input');box.type='checkbox';box.value=f.id;box.disabled=f.status==='Stored — review text';label.append(box,document.createTextNode(' '+f.path+' — '+f.status));p.append(label);list.append(p);}
 }
 if(state.errors.length){const details=document.createElement('details'),summary=document.createElement('summary');summary.textContent='Import warnings';details.append(summary);for(const e of state.errors){const p=document.createElement('p');p.textContent=e;details.append(p);}list.append(details);}
 importButton.hidden=!state.files.some(f=>f.status!=='Stored — review text');selectButton.hidden=importButton.hidden;
}
async function run(cmd,args){
 if(running)return;running=true;paused=false;try{let result=await call(cmd,args);render(result);while(!paused&&['scan','import'].includes(result.phase)){result=await call('step');render(result);}if(paused)status.textContent+=' · Paused. Use Resume.';}catch(e){status.textContent=e.message+' Use Resume to check job state.';}finally{running=false;}
}
$('[data-drive-start]').addEventListener('click',()=>run('start',{url:$('[data-drive-link]').value,category:document.querySelector('select[name="category"]')?.value||'other'}));
$('[data-drive-resume]').addEventListener('click',()=>run('status'));
$('[data-drive-stop]').addEventListener('click',()=>{paused=true;});
selectButton.addEventListener('click',()=>{for(const el of list.querySelectorAll('input[type=checkbox]:not(:disabled)'))el.checked=true;});
importButton.addEventListener('click',()=>run('import',{ids:Array.from(list.querySelectorAll('input:checked'),el=>el.value)}));
})()
