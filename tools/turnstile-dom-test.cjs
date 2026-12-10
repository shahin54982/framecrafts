const assert = require('node:assert/strict');
const fs = require('node:fs');
const {JSDOM} = require('../.test-env/dom-tests/node_modules/jsdom');
const source = fs.readFileSync('frame-crafts-core/assets/frontend.js','utf8');
let checks = 0;
function check(value,label){assert.ok(value,label);checks++;console.log('PASS:',label);}
const settle = async()=>{for(let i=0;i<5;i++)await new Promise(resolve=>setImmediate(resolve));};
function setup(enabled=true, provider=true){
 const dom = new JSDOM(fs.readFileSync(`.test-env/turnstile-${enabled?'enabled':'disabled'}.html`,'utf8'),{url:'http://127.0.0.1:8787/',runScripts:'outside-only',pretendToBeVisual:true});
 const w=dom.window;const renders=[],resets=[],removed=[],posts=[];
 const context={dom,w,renders,resets,removed,posts,policy:{enabled,siteKey:'test_public_site_key_12345'},result:{success:true,data:{message:'Saved successfully.'}},networkError:false};
 w.FCCConfig={ajax:'http://127.0.0.1:8787/wp-admin/admin-ajax.php'};
 if(provider)w.turnstile={render:(container,options)=>{renders.push({container,options,id:`widget-${renders.length}`});return renders.at(-1).id;},reset:id=>{resets.push(id);},remove:id=>removed.push(id)};
 w.fetch=async(url,options)=>{
   if(options.body.get('action')==='fcc_form_token')return {json:async()=>({success:true,data:{nonce:'test-nonce',turnstile:context.policy}})};
   posts.push(Object.fromEntries(options.body.entries()));
   if(context.networkError)throw new Error('Simulated network failure');
   return {status:context.result.success?200:403,json:async()=>context.result};
 };
 w.eval(source);w.document.dispatchEvent(new w.Event('DOMContentLoaded'));return context;
}
function fill(form){for(const[name,value]of Object.entries({name:'Test Visitor',email:'visitor@example.com',phone:'+8801700000000',cv:'https://example.com/cv',subject:'Test enquiry',message:'Test message',note:'Test note'})){const field=form.elements.namedItem(name);if(field)field.value=value;}const select=form.elements.namedItem('job_id');if(select)select.value=select.options[1].value;}
async function submit(ctx,form){form.dispatchEvent(new ctx.w.Event('submit',{bubbles:true,cancelable:true}));await settle();}
(async()=>{
 let ctx=setup();await settle();
 const contact=ctx.w.document.querySelector('[data-fcc-form="contact"]');
 const apply=ctx.w.document.querySelector('[data-fcc-form="application"]');
 check(ctx.renders.length===1&&ctx.renders[0].options.action==='fcc_contact','Contact verification renders immediately; hidden Apply does not');
 ctx.w.document.querySelector('[data-fcc-apply]').click();await settle();
 check(ctx.renders.length===2&&ctx.renders[1].options.action==='fcc_application','Opening Apply modal renders a separate form-bound verification');
 ctx.w.document.querySelector('[data-fcc-close]').click();ctx.w.document.querySelector('[data-fcc-apply]').click();await settle();
 check(ctx.renders.length===2,'Reopening Apply does not duplicate the existing widget');
 fill(contact);await submit(ctx,contact);
 check(ctx.posts.length===0&&contact.querySelector('.form-status').textContent.includes('complete the security'),'Missing verification token prevents frontend submission');
 ctx.renders[0].options.callback('contact-token');await submit(ctx,contact);
 check(ctx.posts.length===1&&ctx.posts[0].turnstile_token==='contact-token','Contact request carries the verified token');
 check(ctx.resets.includes('widget-0')&&contact.elements.name.value==='','Successful submit clears fields and refreshes verification');
 fill(apply);ctx.renders[1].options.callback('apply-token');await submit(ctx,apply);
 check(ctx.posts[1].kind==='application'&&ctx.posts[1].turnstile_token==='apply-token','Apply request sends its own token');
 check(ctx.resets.includes('widget-1'),'Apply verification resets after submission');
 fill(contact);ctx.renders[0].options.callback('old-token');ctx.renders[0].options['expired-callback']();await submit(ctx,contact);
 check(ctx.posts.length===2,'Expired token is cleared and cannot be submitted');
 ctx.renders[0].options.callback('invalid-token');ctx.result={success:false,data:{message:'Verification failed. Please retry.',verification:true}};await submit(ctx,contact);
 check(contact.elements.name.value==='Test Visitor'&&contact.querySelector('.form-status').textContent.includes('Verification failed'),'Verification failure keeps entered form values and shows server error');
 check(ctx.resets.length===3,'Rejected server submission refreshes the challenge');
 ctx.renders[0].options.callback('network-token');ctx.networkError=true;await submit(ctx,contact);
 check(ctx.resets.length===4&&contact.elements.name.value==='Test Visitor','Network failure refreshes token while preserving values');
 ctx.networkError=false;ctx.result={success:true,data:{message:'Saved successfully.'}};ctx.policy={enabled:false,siteKey:''};await submit(ctx,contact);
 check(!contact.querySelector('.fcc-turnstile-wrap')&&ctx.removed.includes('widget-0'),'Fresh server policy removes verification when administrator disables it');
 check(!('turnstile_token'in ctx.posts.at(-1)),'Disabled policy sends no stale Turnstile token');
 ctx.dom.window.close();
 ctx=setup(false);ctx.policy={enabled:true,siteKey:'new_live_site_key_12345'};await settle();
 const cached=ctx.w.document.querySelector('[data-fcc-form="contact"]');fill(cached);await submit(ctx,cached);
 check(ctx.renders.length===1&&ctx.posts.length===0,'Cached markup without a widget receives the current enabled policy on submit');
 ctx.renders[0].options.callback('fresh-cached-token');await submit(ctx,cached);
 check(ctx.posts.length===1&&ctx.posts[0].turnstile_token==='fresh-cached-token','Previously cached form can submit after fresh verification');
 ctx.dom.window.close();
 ctx=setup(true,false);await settle();
 const script=ctx.w.document.querySelector('script[src*="challenges.cloudflare.com"]');
 check(!!script&&script.src==='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit','Loads the official API URL only when verification is enabled');
 script.dispatchEvent(new ctx.w.Event('error'));await settle();
 const blocked=ctx.w.document.querySelector('[data-fcc-form="contact"]');
 check(blocked.querySelector('.fcc-turnstile-help').textContent.includes('Could not load'),'Blocked external script produces an accessible error');
 fill(blocked);blocked.dispatchEvent(new ctx.w.Event('submit',{bubbles:true,cancelable:true}));await settle();
 const retry=ctx.w.document.querySelector('script[src*="challenges.cloudflare.com"]');
 check(!!retry&&retry!==script&&ctx.posts.length===0,'Blocked script can be retried without sending unverified data');
 retry.dispatchEvent(new ctx.w.Event('error'));await settle();
 check(!blocked.querySelector('[type="submit"]').disabled&&blocked.elements.name.value==='Test Visitor','Load failure re-enables Submit and preserves input');
 ctx.dom.window.close();console.log(`TOTAL: ${checks} frontend lifecycle checks passed`);
})().catch(error=>{console.error(error);process.exitCode=1;});
