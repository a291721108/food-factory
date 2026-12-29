(function(){
'use strict';
const labels=Array.from(document.querySelectorAll('.qr-matrix')),s=document.getElementById('qr-status'),btn=document.getElementById('print-button');
if(!s||!btn)return;let failures=0;
for(const n of labels){
  try{
    const m=globalThis.BiscuitQR.matrix(n.dataset.url),p=globalThis.BiscuitQR.svgPath(m);
    const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg');svg.setAttribute('viewBox','0 0 '+p.size+' '+p.size);svg.setAttribute('role','img');svg.setAttribute('aria-label','产品独立溯源码');
    const bg=document.createElementNS(ns,'rect');bg.setAttribute('width',p.size);bg.setAttribute('height',p.size);bg.setAttribute('fill','#fff');
    const path=document.createElementNS(ns,'path');path.setAttribute('d',p.path);path.setAttribute('fill','#000');
    svg.append(bg,path);n.append(svg);
  }catch(e){failures++;n.textContent='二维码生成失败，请核对扫码地址';n.classList.add('qr-error');}
}
btn.disabled=failures>0||labels.length===0;
s.textContent=failures?failures+' 个二维码生成失败，请勿打印。':'已生成 '+labels.length+' 个二维码，建议先试印一张并抽查。';
btn.addEventListener('click',()=>{if(!btn.disabled)window.print();});
})();
