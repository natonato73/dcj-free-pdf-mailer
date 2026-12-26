const fs = require('fs');
const vm = require('vm');
const path = require('path');
const jsPath = path.resolve(__dirname, '../assets/js/dcj-fpm-recaptcha.js');
const source = fs.readFileSync(jsPath, 'utf8');
let listener;
const submits = [];
class FakeForm {
  constructor(id, env, token='') { this.id=id; this.attrs={'data-dcj-recaptcha':'1','data-dcj-recaptcha-sitekey':'site-key-fake','data-dcj-recaptcha-action':'dcj_free_pdf_submit'}; this.token=token; this.status=''; this.button={disabled:false}; this.env=env; this.submitCalls=0; }
  matches(s) { return s==='form[data-dcj-recaptcha="1"]'; }
  getAttribute(k){return this.attrs[k] ?? null;}
  setAttribute(k,v){this.attrs[k]=v;}
  removeAttribute(k){delete this.attrs[k];}
  querySelector(s){ if(s==='input[name="dcj_recaptcha_token"]') return {get value(){return this.form.token},set value(v){this.form.token=v},form:this}; if(s==='button[type="submit"]')return this.button;if(s==='.dcj-fpm-recaptcha-status')return {get textContent(){return this.form.status},set textContent(v){this.form.status=v},form:this}; return null; }
}
function makeEnv(mode='ok') {
  const env={};
  env.document={addEventListener:(name,cb,capture)=>{if(name==='submit'){if(listener)throw Error('duplicate listener'); listener=cb;}}};
  env.HTMLFormElement={prototype:{submit:function(){this.submitCalls++; submits.push(this.id);}}};
  env.setTimeout=(fn,ms)=>setTimeout(fn,ms); env.clearTimeout=(id)=>clearTimeout(id);
  if(mode!=='missing') env.grecaptcha={ready:(cb)=> mode==='notready'?undefined:cb(), execute:(key,opts)=>{
    if(key!=='site-key-fake'||opts.action!=='dcj_free_pdf_submit') throw Error('wrong input');
    if(mode==='reject')return Promise.reject(Error('fake')); if(mode==='empty')return Promise.resolve(''); return Promise.resolve('fake-token-'+Math.random());
  }};
  const ctx={document:env.document,window:env,HTMLFormElement:env.HTMLFormElement,console};
  vm.runInNewContext(source,ctx); return env;
}
function event(form){return {target:form,prevented:false,preventDefault(){this.prevented=true;}}}
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
(async()=>{
  let env=makeEnv('ok'); const a=new FakeForm('A',env), b=new FakeForm('B',env); let ea=event(a),eb=event(b); listener(ea);listener(eb);await sleep(0);
  if(a.submitCalls!==1||b.submitCalls!==1||a.token===''||b.token===''||a.token===b.token)throw Error('multi-form fresh-token failure');
  const dup=event(a);listener(dup); if(!dup.prevented||a.submitCalls!==1)throw Error('duplicate prevention failure');
  listener=null; const missing=makeEnv('missing'); const c=new FakeForm('missing',missing); listener(event(c)); await sleep(0); if(c.submitCalls||!c.status)throw Error('missing API should block POST');
  listener=null; const empty=makeEnv('empty'); const d=new FakeForm('empty',empty); listener(event(d)); await sleep(0); if(d.submitCalls||!d.status)throw Error('empty token should block POST');
  listener=null; const fail=makeEnv('reject'); const e=new FakeForm('reject',fail); listener(event(e)); await sleep(0); if(e.submitCalls||!e.status)throw Error('execute rejection should block POST');
  console.log(JSON.stringify({multi_form_fresh_tokens:'PASS',duplicate_submit_blocked:'PASS',api_unavailable_blocks_post:'PASS',empty_token_blocks_post:'PASS',execute_rejection_blocks_post:'PASS'}));
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
