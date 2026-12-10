const fs = require('fs');
const source = fs.readFileSync('C:/Users/shahi/OneDrive/Desktop/framecrafts/style.css','utf8').replace(/\/\*[\s\S]*?\*\//g,'');
const keep = new Set('btn btn-primary btn-block job-list job-item job-info event-grid event-card date-badge event-info event-meta contact-form form-group gallery-grid gallery-item section-tag job-filters filter-btn job-card job-top job-actions btn-outline job-details job-details-grid emp-form emp-form-grid form-status modal-overlay modal-box modal-close modal-header featured-event featured-event-media featured-event-body featured-meta event-filters event-tag'.split(' '));
function transform(css) {
 let out='', i=0;
 while(i<css.length){const open=css.indexOf('{',i);if(open<0)break;const selector=css.slice(i,open).trim();let level=1,end=open+1;while(level&&end<css.length){if(css[end]==='{')level++;if(css[end]==='}')level--;end++;}const body=css.slice(open+1,end-1);i=end;
 if(selector.startsWith('@media')){const inner=transform(body);if(inner)out+=selector+'{\n'+inner+'}\n';continue;}
 if(selector.startsWith('@'))continue;
 const selectors=selector.split(',').map(x=>x.trim()).filter(x=>{const match=x.match(/^\.([a-zA-Z0-9_-]+)/);return match&&keep.has(match[1]);});
 if(selectors.length)out+=selectors.map(x=>'.fcc '+x).join(',\n')+'{'+body.replace(/([\d.]+)rem\b/g,(_,n)=>(Number(n)*16)+'px')+'}\n';
 }
 return out;
}
const base=`/* Derived from the user-supplied Frame Crafts stylesheet. Scoped to plugin widgets. */
.fcc{--primary-dark:#0f2e24;--primary-blue:#1a73e8;--text-main:#1f2d2a;--text-muted:#5b6b67;--bg-white:#fff;--bg-soft:#f6f8f7;--border-light:#e4ebe8;--shadow-card:0 8px 24px rgba(15,46,36,.08);--radius:12px;--transition:all .3s ease;font-family:'Poppins',sans-serif;font-size:16px;font-weight:400;line-height:1.6;color:var(--text-main);width:100%;text-align:left;-webkit-font-smoothing:antialiased}
.fcc *,.fcc *::before,.fcc *::after{box-sizing:border-box}
.fcc h2,.fcc h3,.fcc h4,.fcc p,.fcc ul{margin:0;padding:0}
.fcc h2,.fcc h3,.fcc h4{font-family:inherit;font-weight:700;line-height:1.25;color:var(--primary-dark)}
.fcc button,.fcc input,.fcc select,.fcc textarea{font-family:inherit;line-height:1.6;letter-spacing:normal;text-transform:none}
.fcc button{box-shadow:none;text-decoration:none}
.fcc img{display:block;max-width:100%}
.fcc .fcc-icon{width:14px;height:14px;display:inline-block;vertical-align:-1px;fill:var(--primary-blue);flex-shrink:0}
`;
const overrides=`
.fcc [hidden]{display:none!important}
.fcc .fcc-honeypot{position:absolute!important;left:-10000px!important;width:1px;height:1px;overflow:hidden}
.fcc .job-info p{margin-bottom:0}
.fcc .job-info p span{display:inline}
.fcc .job-actions .btn{flex-shrink:0}
.fcc .job-details{display:block}
.fcc .form-status:empty{display:none}
.fcc .fcc-error{color:#b42318}
.fcc :focus-visible{outline:2px solid var(--primary-blue);outline-offset:3px}
.fcc .form-group input,.fcc .form-group select,.fcc .form-group textarea{min-height:49px;color:var(--text-main);box-shadow:none}
.fcc .emp-form input:focus,.fcc .emp-form select:focus,.fcc .emp-form textarea:focus{outline:none;border-color:var(--primary-blue);box-shadow:0 0 0 3px rgba(26,115,232,.12)}
.fcc .modal-close{padding:0;font-size:22px;line-height:1}
.fcc .modal-overlay{z-index:999999}
.fcc .featured-event{margin-bottom:0}
.fcc .featured-event-media{height:100%;min-height:290px}
.fcc .featured-event-media img{height:100%;width:100%;object-fit:cover}
.fcc .featured-meta>span{display:inline-block}
.fcc .event-info{min-width:0}
.fcc .event-meta{margin-bottom:10px}
.fcc .event-meta>span{display:inline}
.fcc .gallery-item{margin:0}
.fcc .fcc-empty{text-align:center;color:var(--text-muted);padding:24px}
.fcc button:disabled{opacity:.65;cursor:wait;transform:none}
@media(max-width:768px){.fcc .event-grid{grid-template-columns:1fr}.fcc .modal-box{max-height:90dvh}.fcc .job-actions{flex-wrap:wrap}}
@media(max-width:600px){.fcc .job-top{align-items:flex-start;flex-direction:column}.fcc .job-actions{width:100%}.fcc .job-actions .btn,.fcc .job-actions .btn-outline{flex:1}.fcc .job-item{padding:24px 22px}.fcc .event-card{padding:24px}.fcc .modal-overlay{padding:12px}.fcc .gallery-grid{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.fcc *{transition:none!important;scroll-behavior:auto!important}.fcc .job-item:hover,.fcc .event-card:hover,.fcc .btn-primary:hover{transform:none}}
`;
fs.writeFileSync('frame-crafts-core/assets/frontend.css',base+transform(source)+overrides);
console.log('Scoped CSS generated from reference:',fs.statSync('frame-crafts-core/assets/frontend.css').size,'bytes');
