(() => {
 const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>Array.from(r.querySelectorAll(s));
 const money=n=>'¥'+n.toLocaleString('zh-CN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const grams=n=>n.toLocaleString('zh-CN',{maximumFractionDigits:2})+' g';
 const n=e=>Number(e?.value||0);
 let toastTimer;
 function toast(text){const el=$('[data-toast]');el.textContent=text;el.hidden=false;clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.hidden=true,4500)}
 function closeMenu(){document.body.classList.remove('menu-open');$('[data-menu-close]').hidden=true}
 function reindex(repeat){const rows=$$('[data-rows] > .entry-row',repeat);rows.forEach((row,i)=>{$$('[data-field]',row).forEach(el=>el.name=repeat.dataset.repeat+'['+i+']['+el.dataset.field+']');$('[data-remove]',row).disabled=rows.length<=1})}
 function calc(form){
  if(!form)return;
  if(form.dataset.form==='orders'){let total=0,weight=0;const pack={GT100:[100,6.6],GTBOX:[1000,66],GTCARTON:[10000,660],GT10K:[10000,0]};$$('[data-repeat="items"] .entry-row',form).forEach(row=>{if(row.closest('template'))return;const sku=$('[data-product]',row).value;let qty=n($('[data-qty]',row)),price=n($('[data-price]',row));total+=qty*price;weight+=qty*(pack[sku]?.[0]||0);$('[data-line-total]',row).textContent=money(qty*price)});$('[data-order-total]',form).textContent=money(total);$('[data-order-weight]',form).textContent=grams(weight)}
  if(form.dataset.form==='production'){let total=$$('[data-pack-weight]',form).reduce((a,e)=>a+n(e),0);$('[data-pack-total]',form).textContent=grams(total);let d=n($('[name="compress_good"]',form))-total;$('[data-pack-check]',form).textContent=d===0?'与合格重量一致':'与合格重量相差 '+grams(Math.abs(d))+'，请核对'}
  if(form.dataset.form==='shipment')$('[data-ship-total]',form).textContent=grams($$('[data-ship-weight]',form).reduce((a,e)=>a+n(e),0));
  if(form.dataset.form==='energy'){const a=$('[name="start_reading"]',form),b=$('[name="end_reading"]',form),m=$('[name="multiplier"]',form),o=$('[data-energy]',form);if(a.value!==''&&b.value!==''&&m.value!==''&&n(b)>=n(a))o.value=(n(b)-n(a))*n(m);else o.value=''}
 }
 $$('[data-repeat]').forEach(reindex);$$('[data-form]').forEach(calc);
 function filter(box){let q=($('[data-search]',box)?.value||'').toLowerCase().trim(),state=$('[data-filter]',box)?.value||'';let count=0;$$('tbody tr',box).forEach(row=>{let yes=row.textContent.toLowerCase().includes(q)&&(!state||$$('td',row).some(td=>td.textContent.trim()===state));row.hidden=!yes;if(yes)count++});$('[data-count]',box).textContent='共 '+count+' 条记录'}
 document.addEventListener('input',e=>{if(e.target.matches('[data-search]'))filter(e.target.closest('[data-list]'));let form=e.target.closest('[data-form]');if(form)calc(form)});
 document.addEventListener('change',e=>{if(e.target.matches('[data-filter]'))filter(e.target.closest('[data-list]'));if(e.target.matches('[data-product]')){const p={GT100:6.6,GTBOX:66,GTCARTON:660,GT10K:0};$('[data-price]',e.target.closest('.entry-row')).value=p[e.target.value]||0}calc(e.target.closest('[data-form]'))});
 document.addEventListener('click',e=>{const btn=e.target.closest('button,a,[data-menu-close]');if(!btn)return;
 if(btn.matches('[data-menu]')){document.body.classList.add('menu-open');$('[data-menu-close]').hidden=false}
 if(btn.matches('[data-menu-close]'))closeMenu();
 if(btn.matches('[data-reset]')){const box=btn.closest('[data-list]');$('[data-search]',box).value='';if($('[data-filter]',box))$('[data-filter]',box).value='';filter(box)}
 if(btn.matches('[data-add]')){let rpt=btn.closest('[data-repeat]');$('[data-rows]',rpt).append($('template',rpt).content.cloneNode(true));reindex(rpt);calc(rpt.closest('[data-form]'));syncWeigh(rpt.closest('[data-form]'))}
 if(btn.matches('[data-remove]')){let rpt=btn.closest('[data-repeat]');if(!rpt)return;btn.closest('.entry-row').remove();reindex(rpt);calc(rpt.closest('[data-form]'));syncWeigh(rpt.closest('[data-form]'))}
 if(btn.matches('[data-detail]')){let tr=btn.closest('tr'),table=tr.closest('table'),body=$('[data-dialog-body]');body.replaceChildren();$$('td',tr).slice(0,-1).forEach((td,i)=>{let row=document.createElement('div');row.className='detail-row';let label=document.createElement('span');label.textContent=$$('th',table)[i].textContent;let val=document.createElement('strong');val.textContent=td.textContent;row.append(label,val);body.append(row)});$('[data-dialog]').hidden=false}
 if(btn.matches('[data-close]'))$('[data-dialog]').hidden=true;
 });
 document.addEventListener('keydown',e=>{if(e.key==='Escape'){$('[data-dialog]').hidden=true;closeMenu()}});
// Actual-weighing UI: independent evidence records, never inventory transactions.
const eventConfig={
 round_input:{list:'round_inputs',label:'实际来源原料批次',feed:true},
 round_output:{label:'本次小圆产出',feed:false},
 round_loss:{label:'本次小圆损耗',feed:false},
 half_reweigh:{list:'half_inputs',label:'半成品来源批次',feed:false},
 half_input:{list:'half_inputs',label:'半成品来源批次',feed:true},
 sugar_input:{list:'sugar_inputs',label:'追加糖来源批次',feed:true},
 compress_output:{label:'本次压缩成品产出',feed:false},
 compress_loss:{label:'本次压缩加工损耗',feed:false},
 pack_weight:{list:'packs',label:'实际包装规格',feed:false}
};
const groupLabels={round:'第一阶段 · 小圆生产',compress:'第二阶段 · 压缩加工',pack:'包装称重'};
const livePreviews=new WeakMap();

const photoModal=$('[data-photo-modal]');
function revokeRow(row){const urls=livePreviews.get(row)||[];urls.forEach(URL.revokeObjectURL);livePreviews.delete(row)}
function photoButton(photo){
 const b=document.createElement('button');b.type='button';b.className='photo-thumb';b.dataset.photoOpen='';b.dataset.photoUrl=photo.url;b.dataset.photoName=photo.name;
 const img=document.createElement('img');img.src=photo.url;img.alt=photo.name;img.loading='lazy';
 const cap=document.createElement('span');cap.textContent=photo.name;b.append(img,cap);return b;
}
function previewFiles(input){
 const row=input.closest('[data-weigh-row]'),target=$('[data-photo-preview]',row);
 const files=Array.from(input.files||[]);
 revokeRow(row);target.replaceChildren();
 if(!files.length){target.textContent='尚未选择照片';return}
 if(files.length>6||files.some(f=>!['image/jpeg','image/png','image/webp'].includes(f.type)||f.size>10*1024*1024)){
  input.value='';target.textContent='文件不符合要求，请重新选择 JPG / PNG / WebP，单张≤10MB，每次最多6张。';toast('请检查工作照文件类型、大小及数量');return
 }
 const urls=[];files.forEach(f=>{const url=URL.createObjectURL(f);urls.push(url);target.append(photoButton({url,name:f.name}))});livePreviews.set(row,urls)
}
function updateWeighSources(row){
 const type=$('[data-weigh-type]',row).value,conf=eventConfig[type],source=$('[data-weigh-source]',row),form=row.closest('form'),old=source.value,oldType=source.dataset.type;
 if(!conf)return;
 source.dataset.type=type; $('[data-source-label]',row).textContent=conf.label+(conf.list?' *':'');
 source.replaceChildren();const blank=new Option(conf.list?'请选择实际来源':'随本生产阶段自动关联','');source.append(blank);source.required=!!conf.list;source.disabled=!conf.list;
 const feed=$('[data-weigh-feed]',row);feed.required=conf.feed;feed.placeholder=conf.feed?'例如 1':'选填';
 if(conf.list){
  let values=new Set();
  $$('[data-repeat="'+conf.list+'"] [data-rows] .entry-row',form).forEach(r=>{
    const input=$('[data-field="'+(conf.list==='packs'?'product_id':'stock_id')+'"]',r);
    if(!input||!input.value||values.has(input.value))return;values.add(input.value);
    source.add(new Option(input.options[input.selectedIndex].text,input.value));
  });
  if(oldType===type&&values.has(old))source.value=old;
 }
}
function updateWeighCount(form){
 if(!form)return;
 const rows=$$('[data-weigh-rows] > [data-weigh-row]',form);
 const count=$('[data-weigh-count]',form),photos=$('[data-weigh-photo-count]',form);
 if(count)count.textContent=rows.length+' 次';
 if(photos)photos.textContent=rows.reduce((a,r)=>a+($('[data-weigh-photos]',r).files?.length||0),0);
}
function indexWeigh(group){
 const rows=$$('[data-weigh-rows] > [data-weigh-row]',group),name=group.dataset.weighGroup;
 rows.forEach((row,i)=>{
  $('[data-weigh-index]',row).textContent='第 '+(i+1)+' 条称重记录';
  $('[data-weigh-remove]',row).disabled=(name!=='pack'&&rows.length===1);
  $$('[data-weigh-field]',row).forEach(el=>el.name='weighing['+name+']['+i+']['+el.dataset.weighField+']'+(el.type==='file'?'[]':''));
  updateWeighSources(row);
 });
 $('[data-weigh-empty]',group).hidden=rows.length!==0;
 updateWeighCount(group.closest('form'));
}
function syncWeigh(form){
 if(form?.dataset.form==='production')$$('[data-weigh-group]',form).forEach(indexWeigh);
}
$$('[data-weigh-group]').forEach(indexWeigh);
document.addEventListener('change',e=>{
 if(e.target.matches('[data-weigh-photos]')){previewFiles(e.target);updateWeighCount(e.target.closest('form'))}
 if(e.target.matches('[data-weigh-type]'))updateWeighSources(e.target.closest('[data-weigh-row]'));
 if(e.target.matches('[data-repeat] select'))syncWeigh(e.target.closest('form'));
});
document.addEventListener('click',e=>{
 const btn=e.target.closest('button');if(!btn)return;
 if(btn.matches('[data-weigh-add]')){
  const group=btn.closest('[data-weigh-group]');$('[data-weigh-rows]',group).append($('template',group).content.cloneNode(true));indexWeigh(group);
  $('[data-weigh-rows]',group).lastElementChild.querySelector('[data-weigh-type]').focus();
 }
 if(btn.matches('[data-weigh-remove]')){const group=btn.closest('[data-weigh-group]'),row=btn.closest('[data-weigh-row]');revokeRow(row);row.remove();indexWeigh(group)}
 if(btn.matches('[data-add],[data-remove]')&&btn.closest('[data-form="production"]'))syncWeigh(btn.closest('form'));
 if(btn.matches('[data-photo-open]')&&photoModal){$('[data-photo-large]',photoModal).src=btn.dataset.photoUrl;$('[data-photo-caption]',photoModal).textContent=btn.dataset.photoName;photoModal.hidden=false}
 if(btn.matches('[data-photo-close]')&&photoModal){photoModal.hidden=true;$('[data-photo-large]',photoModal).removeAttribute('src')}
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&photoModal&&!photoModal.hidden){photoModal.hidden=true;$('[data-photo-large]',photoModal).removeAttribute('src')}});
if(photoModal)photoModal.addEventListener('click',e=>{if(e.target===photoModal){photoModal.hidden=true;$('[data-photo-large]',photoModal).removeAttribute('src')}});
 document.addEventListener('submit',e=>{
 const trace=e.target.closest('[data-trace-form]');if(trace){e.preventDefault();let direction=trace.elements.direction.value,batch=trace.elements.batch.value.trim().toUpperCase();let found=(direction==='reverse'&&batch==='CP-20261225-001')||(direction==='forward'&&batch==='RM-20261224-S01');$$('[data-trace-result]').forEach(r=>r.hidden=!found||r.dataset.traceResult!==direction);$('[data-trace-empty]').hidden=found;return}
 if(e.target.matches('[data-form]')){e.preventDefault();toast('页面尚未接入数据库，已完成表单测试，未保存数据。')}
 });
})();

(() => {
'use strict';
const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>Array.from(r.querySelectorAll(s));
const data=id=>JSON.parse(document.getElementById(id)?.textContent||'{}');
const orderForm=$('[data-business-order]'), inboundForm=$('[data-business-inbound]');
const catalog=data('business-order-catalog'), snapshots=data('business-order-snapshots'), materials=data('business-material-catalog');
const num=v=>Number(v||0);
function optionsFor(row, reset=false){
    const product=$('[data-product-id]',row),unit=$('[data-sale-unit]',row),pid=product.value, entry=catalog[pid];
    const history=snapshots[$('[data-original-id]',row).value];
    const same=history&&String(history.product_id)===pid;
    const desired=reset?'':(unit.value||unit.dataset.selected||'');
    const options=(entry?.active?entry.units:[]).map(x=>({...x}));
    if(same){
        const i=options.findIndex(x=>x.sale_unit===history.sale_unit);
        const old={...history,old:true};
        if(i>=0)options[i]=old;else options.unshift(old);
    }
    unit.replaceChildren(new Option('请选择销售单位',''));
    options.forEach(x=>unit.add(new Option(x.sale_unit+(x.old?'（原订单价）':''),x.sale_unit)));
    if(options.some(x=>x.sale_unit===desired))unit.value=desired;else if(options.length)unit.value=options[0].sale_unit;
    unit.dataset.selected=unit.value;
    row._unitOptions=options;
    orderCalc();
}
function orderCalc(){
    if(!orderForm)return;
    let total=0, weight=0;
    $$('[data-order-row]',orderForm).forEach(row=>{
        const unit=$('[data-sale-unit]',row).value,q=$('[data-order-qty]',row),price=$('[data-order-price]',row),amount=$('[data-order-amount]',row);
        const opt=row._unitOptions?.find(x=>x.sale_unit===unit);
        if(!opt){price.value='';amount.value='';$('[data-order-line-hint]',row).textContent='先选择商品及可用销售单位。';return}
        q.step=num(opt.sale_unit_pieces)>0?'1':'0.001';
        q.min=num(opt.sale_unit_pieces)>0?'1':'0.001';
        const n=num(q.value),p=num(opt.unit_price),w=num(opt.sale_unit_weight_g);
        // Browser estimates only; server uses BCMath, ignores all client prices.
        const a=Math.round((n*p+Number.EPSILON)*100)/100;
        price.value=p.toFixed(4);amount.value=a.toFixed(2);total+=a;weight+=n*w;
        $('[data-order-line-hint]',row).textContent='每'+unit+' '+w.toLocaleString('zh-CN')+' g（标称）'+(opt.old?' · 保留原订单单价':'');
    });
    $('[data-business-total]',orderForm).textContent='¥'+total.toLocaleString('zh-CN',{minimumFractionDigits:2,maximumFractionDigits:2});
    $('[data-business-weight]',orderForm).textContent=weight.toLocaleString('zh-CN',{maximumFractionDigits:3})+' g';
}
function inboundCalc(row){
    const mid=$('[data-material-id]',row).value, unit=$('[data-received-unit]',row).value,
      qty=$('[data-received-qty]',row), actual=$('[data-actual-qty]',row), hint=$('[data-conversion-hint]',row);
    const base=materials[mid]?.base_unit;
    const posted=$('[data-posted-stock]',inboundForm)?.value!=='0';
    const quality=$('[data-inbound-quality]',row);
    qty.required=posted;
    if(quality){quality.disabled=!posted;quality.required=posted;}
    actual.disabled=!posted;
    $$('[data-base-unit]',row).forEach(el=>el.textContent=base?'('+base+')':'');
    qty.step=posted&&base==='pcs'&&['pcs','个'].includes(unit)?'1':'0.001';
    if(!posted){
        actual.required=false;actual.readOnly=true;
        hint.textContent='历史台账只保留原始数量，不生成库存。';
        return;
    }
    const factors={g:1,kg:1000,'斤':500};
    const factor=base==='g'?factors[unit]:base==='pcs'&&['pcs','个'].includes(unit)?1:undefined;
    const prior=actual.dataset.wasAuto==='1';
    actual.readOnly=Boolean(factor);
    actual.required=!!base&&!factor;
    actual.step=base==='pcs'?'1':'0.001';
    if(factor){
        // Match server DECIMAL arithmetic exactly; avoid float rounding for entered grams.
        const raw=qty.value;
        if(/^\d+(?:\.\d{1,3})?$/.test(raw)){
            const [whole,frac='']=raw.split('.');
            const scaled=(BigInt(whole)*1000n+BigInt(frac.padEnd(3,'0')))*BigInt(factor);
            const tail=(scaled%1000n).toString().padStart(3,'0');
            actual.value=(scaled/1000n).toString()+(base==='pcs'&&scaled%1000n===0n?'':'.'+tail);
        }else actual.value='';
        actual.dataset.wasAuto='1';
        hint.textContent='根据原单位自动换算，提交后服务器复核。';
    }else{
        if(prior)actual.value='';
        actual.dataset.wasAuto='0';
        hint.textContent=unit==='未知'?'正式入库须确认数量单位；未知请选历史台账。':base==='pcs'?'填写现场实点总件数，不从箱/袋自动推断。':'不能从袋、桶、L等直接推算重量；请填写实称克数。';
    }
}
function updateRows(form){
    const wrap=$('[data-business-rows]',form),rows=Array.from(wrap.children);
    rows.forEach((r,i)=>{
        const del=$('[data-business-remove]',r);if(del)del.disabled=rows.length<=1;
        const number=$('[data-row-number]',r);if(number)number.textContent=i+1;
        if(form===inboundForm) $$('[name]',r).forEach(el=>el.name=el.name.replace(/materials\[\d+\]/,'materials['+i+']'));
    });
}
function attach(form){
    if(!form)return;
    const wrap=$('[data-business-rows]',form),template=$('[data-business-template]',form);
    let next=Math.max(-1,...Array.from(wrap.querySelectorAll('[name]')).map(x=>Number(x.name.match(/\[(\d+)\]/)?.[1]??-1)))+1;
    const init=row=>form===orderForm?optionsFor(row):inboundCalc(row);
    Array.from(wrap.children).forEach(init);
    const inboundMode=()=>{
        if(form!==inboundForm)return;
        const historical=$('[data-posted-stock]',form)?.value==='0';
        const order=$('[data-inbound-order]',form);
        if(order){order.disabled=historical;if(historical)order.value='';}
        Array.from(wrap.children).forEach(row=>{const detail=$('[data-inbound-details]',row);if(detail)detail.open=!historical;inboundCalc(row);});
    };
    inboundMode();
    updateRows(form);
    form.addEventListener('click',e=>{
        const btn=e.target.closest('button');if(!btn)return;
        if(btn.matches('[data-business-add]')){
            const max=form===orderForm?50:100;if(wrap.children.length>=max)return;
            const holder=document.createElement('template');
            holder.innerHTML=template.innerHTML.replaceAll('__INDEX__',String(next++));
            const row=holder.content.firstElementChild;
            wrap.append(row);init(row);if(form===inboundForm&&$('[data-posted-stock]',form)?.value==='0'){const detail=$('[data-inbound-details]',row);if(detail)detail.open=false;}updateRows(form);
        }
        if(btn.matches('[data-business-remove]')&&wrap.children.length>1){
            btn.closest('.business-line').remove();updateRows(form);orderCalc();
        }
    });
    form.addEventListener('change',e=>{
        if(form===orderForm){if(e.target.matches('[data-product-id]'))optionsFor(e.target.closest('[data-order-row]'),true);else orderCalc()}
        else if(e.target.matches('[data-posted-stock]'))inboundMode();
        else if(e.target.matches('[data-material-id],[data-received-unit],[data-received-qty]'))inboundCalc(e.target.closest('[data-inbound-row]'));
    });
    form.addEventListener('input',e=>{
        if(form===orderForm&&e.target.matches('[data-order-qty]'))orderCalc();
        if(form===inboundForm&&e.target.matches('[data-received-qty]'))inboundCalc(e.target.closest('[data-inbound-row]'));
    });
}
attach(orderForm);attach(inboundForm);
document.addEventListener('submit',e=>{
    const msg=e.target.dataset.businessConfirm;
    if(msg&&!window.confirm(msg))e.preventDefault();
});
})();

// V3.3: derive sales conversion from the product's actual packaging, without JSON entry.
(() => {
    const form = document.querySelector('[data-product-form]');
    if (!form) return;
    const $ = (s, root = form) => root.querySelector(s);
    const $$ = (s, root = form) => Array.from(root.querySelectorAll(s));
    const fields = {
        mode: $('[data-pack-mode]'), unit: $('[data-piece-unit]'),
        weight: $('[data-piece-weight]'), box: $('[data-box-pieces]'),
        cartonMode: $('[data-carton-mode]'), carton: $('[data-carton-count]'),
    };
    const editing = form.dataset.productEdit === '1';
    const weightUnits = new Map([['克',1n],['g',1n],['斤',500n],['千克',1000n],['kg',1000n]]);
    const uintMax = 4294967295n;
    const maxMilli = 999999999999999999n;
    const packageUnits = ['块','袋','包','件','盒','箱'];
    const numberOfPieces = v => /^\d+$/.test(v) && BigInt(v) > 0n && BigInt(v) <= uintMax ? BigInt(v) : null;
    function milli(v) {
        if (!/^\d+(?:\.\d{1,3})?$/.test(v)) return null;
        const [whole, frac = ''] = v.split('.');
        const result = BigInt(whole) * 1000n + BigInt(frac.padEnd(3,'0'));
        return result > 0n && result <= maxMilli ? result : null;
    }
    function format(v) {
        if (v === null || v > maxMilli) return '—';
        const fraction = (v % 1000n).toString().padStart(3,'0').replace(/0+$/,'');
        return (v / 1000n).toString() + (fraction ? '.' + fraction : '');
    }
    function pack() {
        const packaged = fields.mode.value === 'packaged';
        const unit = fields.unit.value.trim();
        const weight = milli(fields.weight.value);
        const box = numberOfPieces(fields.box.value);
        const count = numberOfPieces(fields.carton.value);
        const byBoxes = fields.cartonMode.value === 'boxes';
        const carton = count === null ? null : (byBoxes ? (box === null ? null : count * box) : count);
        return {packaged, unit, weight, box, carton: carton !== null && carton <= uintMax ? carton : null, byBoxes};
    }
    function toggle(row, label, input, visible) {
        $(label,row).hidden = !visible;
        const el = $(input,row);
        el.disabled = !visible;
        el.required = visible;
        return el;
    }
    function update() {
        const p = pack();
        $('[data-pack-details]').hidden = !p.packaged;
        [fields.unit, fields.weight, fields.box, fields.carton].forEach(el => el.disabled = !p.packaged);
        fields.cartonMode.disabled = editing || !p.packaged;
        fields.unit.required = fields.weight.required = p.packaged;
        $('[data-carton-label]').textContent = p.byBoxes ? '每箱数量（盒）' : '每箱数量（最小包装个数）';
        $('[data-carton-result]').textContent = p.carton === null ? '—' : p.carton.toString() + (p.unit || '件');
        $('[data-pack-name-hint]').textContent = p.packaged
            ? (p.weight && p.unit ? '留空时自动生成：' + format(p.weight) + 'g/' + p.unit : '留空时按最小包装重量及单位生成。')
            : '留空时自动生成：散装。';
        const summary = [];
        if (!p.packaged) summary.push('散装商品：按实际重量或自定义散装单位销售。');
        else if (!p.unit || !p.weight) summary.push('请填写最小包装单位和净重。');
        else {
            summary.push('每' + p.unit + '净重 ' + format(p.weight) + ' g');
            if (p.box) summary.push('每盒 ' + p.box + p.unit + '，' + format(p.weight*p.box) + ' g');
            if (p.carton) summary.push('每箱 ' + p.carton + p.unit + '，' + format(p.weight*p.carton) + ' g');
            if (fields.carton.value && !p.carton) summary.push('请检查每箱数量或先设置每盒数量');
        }
        $('[data-pack-summary]').textContent = summary.join('；');
        const units = [...(p.packaged && p.unit ? [p.unit] : []), ...(p.packaged && p.box ? ['盒'] : []), ...(p.packaged && p.carton ? ['箱'] : []), '克','斤','千克'];
        const datalist = $('#product-sale-units');
        datalist.replaceChildren(...Array.from(new Set(units)).map(unit => {
            const option = document.createElement('option'); option.value = unit; return option;
        }));
        const rows = $$('[data-price-row]', $('[data-price-rows]'));
        const seen = new Set();
        rows.forEach((row,i) => {
            $$('input[name]',row).forEach(el => el.name = el.name.replace(/sale_rows\[\d+\]/, 'sale_rows['+i+']'));
            $('[data-price-row-title]',row).textContent = i === 0 ? '默认销售单位' : '其他销售单位 ' + i;
            $('[data-price-remove]',row).disabled = rows.length === 1;
            const unitInput = $('[data-price-unit]',row);
            const unit = unitInput.value.trim();
            let pieces = null, grams = null, warning = '', customPieces = false, customWeight = false;
            if (!unit) warning = '请选择或填写销售单位。';
            else if (weightUnits.has(unit)) grams = weightUnits.get(unit)*1000n;
            else if (p.packaged && unit === p.unit) {pieces=1n; grams=p.weight;}
            else if (p.packaged && (unit === '盒' || unit === '箱')) {
                pieces = unit === '盒' ? p.box : p.carton;
                if (!pieces) warning = '请先在包装规格中设置' + unit + '的实际包装数量。';
            } else if (p.packaged) customPieces = true;
            else if (packageUnits.includes(unit)) warning = '散装请使用重量单位或其他实际散装计价单位。';
            else customWeight = true;
            const customP = toggle(row,'[data-custom-pieces]','[data-custom-pieces-input]',customPieces);
            const customW = toggle(row,'[data-custom-weight]','[data-custom-weight-input]',customWeight);
            if (customPieces) {
                pieces = numberOfPieces(customP.value);
                if (!pieces) warning = '请填写每个销售单位包含的最小包装数量。';
            }
            if (customWeight) {
                grams = milli(customW.value);
                if (!grams) warning = '请填写每个销售单位的标称净重（克）。';
            }
            if (pieces && p.weight) grams = pieces * p.weight;
            if (grams !== null && grams > maxMilli) warning = '单位克重超出允许范围，请检查数量。';
            if (unit && !warning && grams === null) warning = '请先补全实际包装重量。';
            const canonical = ({g:'克',kg:'千克'})[unit] || unit;
            if (unit && seen.has(canonical)) warning = '销售单位重复。';
            if (unit) seen.add(canonical);
            $('[data-price-conversion]',row).textContent = warning ? '—' :
                (pieces ? pieces.toString() + (p.unit || '件') + ' · ' : '') + format(grams) + ' g / ' + unit;
            const hint = $('[data-price-hint]',row);
            hint.textContent = warning || '价格单位：元/' + unit;
            hint.classList.toggle('field-error',!!warning && !!unit);
            hint.classList.toggle('muted',!warning || !unit);
        });
        $('[data-price-add]').disabled = rows.length >= 11;
    }
    // Suggest the default unit after filling packaging, but never override a user's typed price unit.
    form.addEventListener('change', e => {
        if (e.target === fields.unit || e.target === fields.mode) {
            const first = $('[data-price-unit]', $('[data-price-rows]'));
            if (!editing && first && !first.value.trim()) first.value = fields.mode.value === 'bulk' ? '斤' : fields.unit.value.trim();
        }
        update();
    });
    form.addEventListener('input', update);
    form.addEventListener('click', e => {
        const rows = $('[data-price-rows]');
        if (e.target.closest('[data-price-add]') && $$('[data-price-row]',rows).length < 11) {
            const count = $$('[data-price-row]',rows).length;
            rows.insertAdjacentHTML('beforeend', $('[data-price-template]').innerHTML.replaceAll('__INDEX__',String(count)));
            update();
            $('[data-price-unit]',rows.lastElementChild).focus();
        }
        const remove = e.target.closest('[data-price-remove]');
        if (remove && $$('[data-price-row]',rows).length > 1) {
            remove.closest('[data-price-row]').remove();
            update();
        }
    });
    form.addEventListener('submit',update);
    update();
})();

// V3.4 Daily weighing: optional structured values, no inventory posting.
(() => {
    document.querySelectorAll('[data-daily-weights]').forEach(group=>{
        const rows=group.querySelector('[data-weight-rows]');
        const template=group.querySelector('[data-weight-template]');
        const sync=()=>{
            Array.from(rows.children).forEach((row,i)=>{
                row.querySelectorAll('[name]').forEach(el=>el.name=el.name.replace(/\[\d+\]/,'['+i+']'));
                const qty=row.querySelector('[data-weight-qty]').value;
                const unit=row.querySelector('[data-weight-unit]').value;
                const factor={g:1n,kg:1000n,'斤':500n}[unit];
                let text='—';
                if(/^\d+(?:\.\d{1,3})?$/.test(qty)&&factor){
                    const [whole,frac='']=qty.split('.');
                    const value=(BigInt(whole)*1000n+BigInt(frac.padEnd(3,'0')))*factor;
                    const dec=(value%1000n).toString().padStart(3,'0').replace(/0+$/,'');
                    text=(value/1000n).toString()+(dec?'.'+dec:'')+' g';
                }
                row.querySelector('[data-weight-grams]').textContent=text;
            });
            group.querySelector('[data-weight-add]').disabled=rows.children.length>=100;
        };
        group.addEventListener('click',e=>{
            if(e.target.closest('[data-weight-add]')&&rows.children.length<100){
                rows.insertAdjacentHTML('beforeend',template.innerHTML.replaceAll('__INDEX__',String(rows.children.length)));
                sync();
            }
            if(e.target.closest('[data-weight-remove]')){e.target.closest('[data-weight-row]').remove();sync();}
        });
        group.addEventListener('input',sync);
        group.addEventListener('change',sync);
        sync();
    });
})();
