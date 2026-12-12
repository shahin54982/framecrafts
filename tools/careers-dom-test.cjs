const assert = require('node:assert/strict');
const fs = require('node:fs');
const {JSDOM} = require('../.test-env/dom-tests/node_modules/jsdom');
let count = 0;
function check(ok, label){assert.ok(ok, label); count++; console.log('PASS:',label);}
const dom = new JSDOM(fs.readFileSync('.test-env/job-status-markup.html','utf8'), {url:'http://127.0.0.1:8791/',runScripts:'outside-only',pretendToBeVisual:true});
const w = dom.window, posts = [];
w.FCCConfig = {ajax:'http://127.0.0.1:8791/wp-admin/admin-ajax.php'};
w.fetch = async (url, options) => {
    if (options.body instanceof w.URLSearchParams) return {json:async()=>({success:true,data:{nonce:'synthetic',turnstile:{enabled:false}}})};
    posts.push(options.body); return {status:200,json:async()=>({success:true,data:{message:'Application received'}})};
};
w.eval(fs.readFileSync('frame-crafts-core/assets/frontend.js','utf8')); w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
const form = w.document.querySelector('[data-fcc-form="application"]');
const fileInput = form.elements.namedItem('cv_file'); let files = [];
Object.defineProperty(fileInput,'files',{configurable:true,get:()=>files});
const settle = async()=>{for(let i=0;i<6;i++) await new Promise(resolve=>setImmediate(resolve));};
function fill(){for(const[name,value]of Object.entries({name:'Synthetic candidate',email:'candidate@example.test',phone:'+8801700000000',cv:''})){form.elements.namedItem(name).value=value;}form.elements.namedItem('job_id').value=form.elements.namedItem('job_id').options[1].value;}
async function submit(){form.dispatchEvent(new w.Event('submit',{bubbles:true,cancelable:true}));await settle();}
(async()=>{
    const closed = w.document.querySelector('.fcc-job-closed'); closed.click();
    check(w.document.querySelector('.modal-overlay').hidden,'Closed button cannot open Apply modal');
    const details = closed.closest('.job-card').querySelector('[data-fcc-details]'); details.click();
    check(details.getAttribute('aria-expanded')==='true' && !closed.closest('.job-card').querySelector('.job-details').hidden,'Closed job details and benefits can still expand');
    w.document.querySelector('[data-fcc-apply]').click();
    check(!w.document.querySelector('.modal-overlay').hidden,'Open position still opens Apply modal');
    fill(); await submit(); check(posts.length===0 && form.elements.namedItem('cv').validationMessage.includes('CV / portfolio'),'Missing CV link and PDF prevents submission');
    files=[new w.File(['text'],'cv.txt',{type:'text/plain'})]; await submit();
    check(posts.length===0 && fileInput.validationMessage.includes('PDF'),'Non-PDF file is rejected in browser');
    files=[new w.File(['text'],'cv.pdf',{type:'text/plain'})]; await submit();
    check(posts.length===0,'Renamed text file is rejected in browser');
    files=[new w.File(['x'.repeat(2*1024*1024+1)],'cv.pdf',{type:'application/pdf'})]; await submit();
    check(posts.length===0 && fileInput.validationMessage.includes('2 MB'),'Oversized PDF is rejected in browser');
    files=[new w.File(['%PDF-1.4\n%%EOF'],'cv.pdf',{type:'application/pdf'})]; fileInput.dispatchEvent(new w.Event('change',{bubbles:true}));
    check(!fileInput.validationMessage && !form.elements.namedItem('cv').validationMessage,'Choosing a replacement clears previous validation errors');
    await submit(); check(posts.length===1,'Selected PDF allows frontend submission without a link');
    files=[];fill();form.elements.namedItem('cv').value='https://example.org/cv';await submit();
    check(posts.length===2 && posts[1].get('cv')==='https://example.org/cv','Link-only application remains supported');
    check(form.querySelector('.form-status').textContent==='Application received','Application success is shown accessibly');
    dom.window.close();console.log(`TOTAL: ${count} careers frontend checks passed`);
})().catch(error=>{dom.window.close();console.error(error);process.exitCode=1;});
