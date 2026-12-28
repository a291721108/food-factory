(function(){
 'use strict';
 const LIMIT=1000000000n,MAX=999999999999999999n;
 const FOOD=['克','斤','千克','袋','件'],PACK=['个','件','袋','盒','箱'];
 const fail=m=>{throw new Error(m);};
 function scaled(value){const s=String(value??'');if(!/^\d{1,15}(?:\.\d{1,3})?$/.test(s))fail('请输入最多3位小数的有效数量。');const [a,b='']=s.split('.');return BigInt(a+b.padEnd(3,'0'));}
 function format(n){const s=String(n).padStart(4,'0');return s.slice(0,-3)+'.'+s.slice(-3);}
 function calculate(type,unit,qty,content){
   type=Number(type);if(![1,2].includes(type))fail('无效物料类型。');
   const food=type===1;if(!(food?FOOD:PACK).includes(unit))fail('录入单位与物料类型不符。');
   const q=scaled(qty);if(q<1n||q>LIMIT)fail('实收数量须大于0且不超过1000000。');
   const packed=food?['袋','件'].includes(unit):unit!=='个';
   let actual;
   if(packed){if(q%1000n!==0n)fail('按袋、件、盒、箱录入须为整数。');const u=scaled(content);if(u<1n||u>LIMIT||(!food&&u%1000n!==0n))fail('单位换算量无效，包材内含个数须为整数。');actual=q/1000n*u;}
   else {if(!food&&q%1000n!==0n)fail('包材按个录入须为整数。');actual=q*(unit==='斤'?500n:unit==='千克'?1000n:1n);}
   if(actual<1n||actual>MAX)fail('基础库存量超出允许范围。');
   return {actual,base:food?'g':'pcs'};
 }
 if(typeof module!=='undefined'&&module.exports)module.exports={calculate,format};
 if(typeof document==='undefined')return;
 const display=globalThis.BiscuitNumber;
 document.querySelectorAll('[data-inbound-form]').forEach(form=>{
   const config=JSON.parse(form.dataset.config),materials=config.materials;
   const rows=form.querySelector('[data-rows]'),template=form.querySelector('template'),add=form.querySelector('[data-add]'),submit=form.querySelector('[data-submit]');
   let counter=0;
   const scalar=v=>typeof v==='string'||typeof v==='number'?String(v):'';
   const field=(row,name)=>row.querySelector('[data-field="'+name+'"]');
   const options=(el,list,current)=>{el.replaceChildren();for(const [v,label] of list){const opt=document.createElement('option');opt.value=v;opt.textContent=label;el.append(opt);}el.value=current;if(el.selectedIndex<0)el.selectedIndex=0;};
   function material(row){return Object.prototype.hasOwnProperty.call(materials,field(row,'material_id').value)?materials[field(row,'material_id').value]:null;}
   function setUnits(row,current){const m=material(row),units=m?(Number(m.type)===1?FOOD:PACK):[];options(field(row,'input_unit'),units.length?units.map(u=>[u,u]):[['','先选物料']],current);}
   function refresh(){
     const list=[...rows.querySelectorAll('[data-line]')];let food=0n,pack=0n,complete=true,files=0;
     list.forEach((row,i)=>{
       row.querySelector('[data-row-title]').textContent='到货明细 '+(i+1);
       row.querySelector('[data-remove]').disabled=list.length<=1;
       const m=material(row),u=field(row,'input_unit').value,q=field(row,'input_qty').value;
       const per=field(row,'unit_content'),wrap=row.querySelector('[data-content-wrap]'),error=row.querySelector('[data-error]'),out=row.querySelector('[data-actual]');
       const foodType=m&&Number(m.type)===1,packType=m&&Number(m.type)===2;
       const needs=!!m&&(foodType?['袋','件'].includes(u):u!=='个');
       wrap.hidden=!needs;per.disabled=!needs;per.required=needs;row.querySelector('[data-content-label]').textContent=foodType?'每'+u+'实际净重（克）':'每'+u+'实际内含个数';
       error.textContent='';out.textContent='—';
       files+=field(row,'photos').files.length+field(row,'report').files.length;
       if(!m||!q||(needs&&!per.value)){complete=false;return;}
       try{const result=calculate(m.type,u,q,per.value);out.textContent=display.quantity(format(result.actual),result.base)+(result.base==='g'?' 克':' 个');if(result.base==='g')food+=result.actual;else pack+=result.actual;}
       catch(e){complete=false;error.textContent=e.message;}
     });
     form.querySelector('[data-food-total]').textContent=complete?display.scaled(food)+' 克':'—';
     form.querySelector('[data-pack-total]').textContent=complete?display.quantity(format(pack),'pcs')+' 个':'—';
     form.querySelector('[data-file-count]').textContent=files+' / 15 个文件';
     form.querySelector('[data-file-count]').classList.toggle('inbound-error',files>15);
     add.disabled=list.length>=30;submit.disabled=form.dataset.sent==='1';
     const order=form.elements.order_id;
     if(form.elements.source_type.value!=='1'){order.value='';order.disabled=true;}else order.disabled=false;
   }
   function append(raw={}){
     if(rows.children.length>=30)return;
     if(!raw||typeof raw!=='object')raw={};
     const frag=template.content.cloneNode(true),row=frag.querySelector('[data-line]'),i=counter++;
     row.querySelectorAll('[data-field]').forEach(el=>{const name=el.dataset.field;el.name='lines['+i+']['+name+']'+(name==='photos'?'[]':'');if(el.type!=='file'&&name!=='material_id'&&name!=='input_unit')el.value=scalar(raw[name]??(name==='quality_status'?0:''));});
     const list=[['','请选择物料'],...Object.values(materials).map(m=>[m.id,m.name+' · '+m.code+(Number(m.type)===1?' · 原料':' · 包材')])];
     options(field(row,'material_id'),list,scalar(raw.material_id));setUnits(row,scalar(raw.input_unit));rows.append(frag);
   }
   (Array.isArray(config.rows)?config.rows:[]).slice(0,30).forEach(append);if(!rows.children.length)append();
   add.addEventListener('click',()=>{append();refresh();});
   rows.addEventListener('change',e=>{const row=e.target.closest('[data-line]');if(row&&e.target===field(row,'material_id')){setUnits(row,'');field(row,'unit_content').value='';field(row,'quality_status').value='0';}else if(row&&e.target===field(row,'input_unit')){field(row,'unit_content').value='';}refresh();});
   rows.addEventListener('input',refresh);form.elements.source_type.addEventListener('change',refresh);
   rows.addEventListener('click',e=>{const remove=e.target.closest('[data-remove]');if(remove&&!remove.disabled){remove.closest('[data-line]').remove();refresh();}});
   form.addEventListener('submit',e=>{if(form.dataset.sent==='1'){e.preventDefault();return;}form.dataset.sent='1';submit.disabled=true;submit.textContent='保存中…';});
   window.addEventListener('pageshow',()=>{form.dataset.sent='0';submit.textContent='确认到货并入库';refresh();});
   refresh();
 });
})();
