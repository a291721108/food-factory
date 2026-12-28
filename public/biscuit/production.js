(function(){
'use strict';
const max=999999999999999999n, limit=1000000000n;
function scaled(value,maxDigits=15){
  const str=String(value??'');
  if(!new RegExp('^\\d{1,'+maxDigits+'}(?:\\.\\d{1,3})?$').test(str))throw Error('数量最多3位小数');
  const [i,d='']=str.split('.');
  return BigInt(i)*1000n+BigInt(d.padEnd(3,'0'));
}
function format(n){const neg=n<0n;let s=(neg?-n:n).toString().padStart(4,'0');return(neg?'-':'')+s.slice(0,-3)+'.'+s.slice(-3);}
function amount(q,unit,zero=false){
  const n=scaled(q,7);
  if((!zero&&n===0n)||n>limit)throw Error('数量须为正数且不超过1000000');
  if(unit==='个'&&n%1000n!==0n)throw Error('包材为整数个');
  const f={'克':1n,'斤':500n,'千克':1000n,'个':1n}[unit];
  if(!f)throw Error('单位无效');return n*f;
}
function lossRate(loss,food){
  if(loss===null||food<=0n)return null;
  if(loss<0n||loss>food)throw Error('损耗重量不能超过本批实际食品原料投入');
  const b=(loss*10000n+food/2n)/food;
  return (b/100n).toString()+'.'+(b%100n).toString().padStart(2,'0');
}
function packed(cartons,boxes,loose,perCarton,perBox){
  const vals=[cartons,boxes,loose].map(v=>{if(!/^\d{1,9}$/.test(String(v)))throw Error('包装数量须为非负整数');const n=BigInt(v);if(n>100000000n)throw Error('包装数量过大');return n;});
  const cp=BigInt(perCarton||0),bp=BigInt(perBox||0);
  if((vals[0]>0n&&(cp<=0n||cp>100000n))||(vals[1]>0n&&(bp<=0n||bp>10000n)))throw Error('商品未配置箱或盒规格');
  const total=vals[0]*cp+vals[1]*bp+vals[2];
  if(total>100000000n)throw Error('包装块数过大');return total;
}
function eligible(lot,materialId,date,pack=false){
  if(!date||String(lot.material_id)!==String(materialId)||Number(lot.type)!==(pack?4:1)||lot.base_unit!==(pack?'pcs':'g')||!lot.stocked_date||lot.stocked_date>date)return false;
  if(!pack&&(!lot.produced_on||!lot.expires_on))return false;
  return (!lot.produced_on||lot.produced_on<=date)&&(!lot.expires_on||lot.expires_on>=date);
}
function allocate(lots,materialId,date,need,used,pack=false){
  let remaining=need;const result=[];
  if(need<=0n)throw Error('请先填写实际称重量');
  for(const lot of lots){
    if(!eligible(lot,materialId,date,pack))continue;
    const id=String(lot.id),balance=scaled(lot.remain_qty)-(used.get(id)||0n);
    if(balance<=0n||(pack&&balance%1000n!==0n))continue;
    const take=balance<remaining?balance:remaining;
    if(take>0n){result.push({stock_id:id,qty:format(take)});remaining-=take;}
    if(remaining===0n)break;
  }
  if(remaining!==0n)throw Error('当前所选日期的有效批次剩余量不足，不能自动填满');
  if(result.length>5)throw Error('推荐来源超过5个，请拆分实际称重记录或人工记录');
  return result;
}
// Calendar-month arithmetic without local-time/DST or Date month-overflow behaviour.
function expiryDate(producedOn,months){
  const n=Number(months),match=/^(\d{4})-(\d{2})-(\d{2})$/.exec(producedOn||'');
  if(!Number.isInteger(n)||n<1||n>120||!match)return null;
  const days=(y,m)=>[31,y%4===0&&(y%100!==0||y%400===0)?29:28,31,30,31,30,31,31,30,31,30,31][m-1];
  const [year,month,day]=match.slice(1).map(Number);
  if(year<1||month<1||month>12||day<1||day>days(year,month))return null;
  const total=year*12+month-1+n,y=Math.floor(total/12),m=total%12+1;
  if(y>9999)return null;
  return String(y).padStart(4,'0')+'-'+String(m).padStart(2,'0')+'-'+String(Math.min(day,days(y,m))).padStart(2,'0');
}
const api={scaled,format,amount,packed,eligible,allocate,lossRate,expiryDate};
if(typeof module!=='undefined'&&module.exports)module.exports=api;
if(typeof document==='undefined')return;
const form=document.getElementById('production-form'),configEl=document.getElementById('prod-config');
if(!form||!configEl)return;
const display=globalThis.BiscuitNumber;
const cfg=JSON.parse(configEl.textContent),catalog=Object.fromEntries(cfg.materials.map(m=>[String(m.id),m])),products=Object.fromEntries(cfg.products.map(p=>[String(p.id),p]));
const field=name=>form.elements.namedItem(name), val=name=>field(name)?.value||'';
const kinds=['first','crush','second','pack'];const counters={first:0,crush:0,second:0,pack:0};const defaults={first:'started_on',crush:'compressed_on',second:'compressed_on',pack:'packed_on'};
const allRows=kind=>Array.from(document.getElementById('rows-'+kind).children);
const element=(tag,attrs={},label='')=>{const e=document.createElement(tag);for(const [k,v] of Object.entries(attrs)){if(k==='class')e.className=v;else if(k==='required')e.required=Boolean(v);else if(k==='value')e.value=String(v??'');else e.setAttribute(k,v);}if(label)e.textContent=label;return e;};
function label(text,control,hint){const e=element('label',{class:'field'});e.append(document.createTextNode(text),control);if(hint)e.append(element('small',{class:'muted'},hint));return e;}
function select(name,options,value,required=true){const el=element('select',{name,required});for(const [id,title]of options){const op=element('option',{value:id},title);el.append(op);}el.value=String(value??'');return el;}
const input=(name,value,attrs={})=>element('input',{name,value,...attrs});
function button(text,fn){const b=element('button',{type:'button',class:'btn'},text);b.addEventListener('click',fn);return b;}
function installPreview(container,file,count){
  const preview=container.querySelector('[data-preview]');
  let urls=[];
  file.addEventListener('change',()=>{
    urls.forEach(u=>URL.revokeObjectURL(u));urls=[];preview.replaceChildren();
    if(file.files.length>5){alert('每组最多5张工作照');file.value='';}
    count.value=String(file.files.length);
    for(const f of file.files){
      if(f.size>5*1024*1024){alert('单张照片不得超过5MB');file.value='';count.value='0';urls.forEach(u=>URL.revokeObjectURL(u));urls=[];preview.replaceChildren();break;}
      const url=URL.createObjectURL(f);urls.push(url);
      const im=element('img',{src:url,alt:f.name,title:f.name});preview.append(im);
    }
  });
}
function lotOptions(row,keep){
  const mat=row.querySelector('[data-material]')?.value,date=row.querySelector('[data-used-on]').value,pack=row.dataset.kind==='pack';
  const out=[['','选择真实来源批次']];
  for(const lot of cfg.lots){
    if(!eligible(lot,mat,date,pack))continue;
    out.push([String(lot.id),lot.lot_no+' | 余 '+display.quantity(lot.remain_qty,pack?'pcs':'g')+' '+(pack?'个':'g')+' | 生产 '+(lot.produced_on||'—')+' | 到期 '+(lot.expires_on||'—')]);
  }
  if(keep&&!out.some(o=>o[0]===String(keep)))out.push([String(keep),'原选择 #'+keep+'（当前不可用，请重新核对）']);
  return out;
}
function replaceOptions(el,opts,keep){
  el.replaceChildren(...opts.map(([id,text])=>element('option',{value:id},text)));el.value=String(keep??'');
}
function addAllocation(row,initial={}){
  const box=row.querySelector('[data-allocation-list]');if(box.children.length>=5){alert('每次称重最多5个来源，请拆分实际称重');return;}
  const idx=Number(row.dataset.allocCounter||0);row.dataset.allocCounter=String(idx+1);
  const prefix=row.dataset.prefix+'[allocations]['+idx+']';
  const wrap=element('div',{class:'prod-allocation'}),sel=select(prefix+'[stock_id]',lotOptions(row,initial.stock_id),initial.stock_id||'');
  sel.dataset.stockId='1';
  const qty=input(prefix+'[qty]',(row.dataset.kind==='pack'?String(initial.qty??'').replace(/^(\d+)\.0+$/,'$1'):display.input(initial.qty)),{required:true,inputmode:'decimal',maxlength:19});qty.dataset.allocQty='1';
  wrap.append(label('实际来源（按临期排序）',sel),label(row.dataset.kind==='pack'?'来源数量（个）':'来源重量（g）',qty),button('移除',()=>{wrap.remove();if(!box.children.length)addAllocation(row);refresh();}));
  box.append(wrap);
}
function refreshLots(row,reset=false){
  for(const sel of row.querySelectorAll('[data-stock-id]')){const keep=reset?'':sel.value;replaceOptions(sel,lotOptions(row,keep),keep);}
}
function getOtherUsage(row){
  const used=new Map();
  for(const k of ['first','second','pack'])for(const other of allRows(k)){
    if(other===row)continue;
    for(const a of other.querySelectorAll('.prod-allocation')){
      const id=a.querySelector('[data-stock-id]').value,v=a.querySelector('[data-alloc-qty]').value;
      if(id&&v){try{used.set(id,(used.get(id)||0n)+scaled(v));}catch{}}
    }
  }
  return used;
}
function suggest(row){
  try{
    const qty=amount(row.querySelector('[data-qty]').value,row.querySelector('[data-unit]').value);
    const mat=row.querySelector('[data-material]').value,date=row.querySelector('[data-used-on]').value;
    if(!mat)throw Error('请先选择实际物料');
    const result=allocate(cfg.lots,mat,date,qty,getOtherUsage(row),row.dataset.kind==='pack');
    const box=row.querySelector('[data-allocation-list]');
    box.replaceChildren();row.dataset.allocCounter='0';result.forEach(a=>addAllocation(row,a));refresh();
  }catch(e){alert(e.message);}
}
function addRow(kind,initial={}){
  const list=document.getElementById('rows-'+kind);if(list.children.length>=20){alert('该区最多20次称重记录');return;}
  const i=counters[kind]++,prefix=kind+'['+i+']',row=element('article',{class:'prod-row'});
  row.dataset.kind=kind;row.dataset.prefix=prefix;row.dataset.allocCounter='0';
  const title={'first':'原料称重','crush':'小圆碎料称重','second':'追加原料称重','pack':'包材实际使用'}[kind];
  const head=element('div',{class:'prod-head'});head.append(element('strong',{},title+' '+(list.children.length+1)),button('移除本行',()=>{if(list.children.length===1&&kind!=='pack'){alert('至少保留一行记录');return;}row.remove();refresh();}));row.append(head);
  const grid=element('div',{class:'prod-grid'});
  const round=input(prefix+'[round_no]',initial.round_no??(kind==='crush'||kind==='second'?list.children.length+1:1),{type:'number',min:1,max:999,step:1,required:true});
  const date=input(prefix+'[used_on]',initial.used_on||val(defaults[kind])||cfg.today,{type:'date',max:cfg.today,required:true});date.dataset.usedOn='1';date.dataset.autoDate=initial.used_on?'0':'1';
  date.addEventListener('change',()=>{date.dataset.autoDate='0';refreshLots(row);refresh();});
  const time=input(prefix+'[measured_time]',initial.measured_time||'',{type:'time'});
  grid.append(label('投料序号',round),label('实际日期',date),label('实际时间（可空）',time));
  if(kind!=='crush'){
    const options=[['','请选择实际物料'],...cfg.materials.filter(m=>Number(m.type)===(kind==='pack'?2:1)).map(m=>[String(m.id),m.name+' / '+m.code])];
    const mat=select(prefix+'[material_id]',options,initial.material_id||(kind==='second'?val('sugar_material_id'):''));mat.dataset.material='1';
    mat.addEventListener('change',()=>{refreshLots(row,true);refresh();});grid.append(label('实际物料',mat));
  }
  const weight=input(prefix+'[qty]',(kind==='pack'?String(initial.qty??'').replace(/^(\d+)\.0+$/,'$1'):display.input(initial.qty)),{required:true,inputmode:'decimal',maxlength:12});weight.dataset.qty='1';
  const units=kind==='pack'?[['个','个']]:['斤','克','千克'].map(x=>[x,x]);
  const unit=select(prefix+'[unit]',units,initial.unit||(kind==='pack'?'个':'斤'));unit.dataset.unit='1';
  grid.append(label(kind==='pack'?'实际使用数量':'实际称重',weight),label('录入单位',unit));
  row.append(grid);
  if(kind!=='crush'){
    const ctrl=element('div',{class:'prod-head prod-allocation-head'});ctrl.append(element('strong',{},'实际来源分配'),button('推荐有效批次及数量',()=>suggest(row)),button('＋ 添加来源',()=>addAllocation(row)));row.append(ctrl);
    const box=element('div',{'data-allocation-list':'1'});row.append(box);
    const values=Object.values(initial.allocations||{});(values.length?values:[{}]).forEach(a=>addAllocation(row,a));
    const read=element('div',{'data-allocated':'1',class:'prod-allocated'});row.append(read);
  }
  const ev=document.getElementById('prod-evidence-template').content.cloneNode(true), container=ev.querySelector('.prod-evidence');
  for(const item of container.querySelectorAll('[data-f]')){item.name=prefix+'['+item.dataset.f+']'+(item.type==='file'?'[]':'');if(item.dataset.f==='photo_reason')item.value=initial.photo_reason||'';}
  installPreview(container,container.querySelector('input[type=file]'),container.querySelector('[data-f=photo_count]'));row.append(ev);
  const remark=element('input',{name:prefix+'[remark]',value:initial.remark||'',maxlength:500,placeholder:'如实际批号差异、投料或操作说明'});row.append(label('备注（可空）',remark));
  list.append(row);refresh();
}
let lastPack=null;
function refreshExpiry(product){
  const expiry=field('expires_on'),mode=field('expiry_mode'),summary=document.getElementById('prod-expiry-summary'),reset=document.getElementById('prod-reset-expiry');
  if(!expiry||!mode||!summary||!reset)return;
  const months=Number(product?.shelf_life_months),date=val('produced_on'),calculated=expiryDate(date,months);
  if(mode.value!=='manual'){mode.value='auto';expiry.value=calculated||'';}
  const manual=mode.value==='manual';
  let message=!product?'请先选择商品SKU。':!(Number.isInteger(months)&&months>=1&&months<=120)?'当前SKU未配置有效保质期，请完善SKU或核实后手动填写。':!calculated?'SKU保质期：'+months+'个月 · 请核对标签生产日期。':'SKU保质期：'+months+'个月 · 标签生产日期：'+date+' · 自动计算到期日：'+calculated;
  if(manual)message+=' · 手动到期日：'+(expiry.value||'未填写')+'（请核对实际标签）';
  if(expiry.value&&val('stocked_on')&&expiry.value<val('stocked_on'))message+=' · 到期日早于入库日期，请核对。';
  summary.textContent=message;
  summary.classList.toggle('prod-mismatch',!calculated||!!(expiry.value&&val('stocked_on')&&expiry.value<val('stocked_on'))||(manual&&expiry.value!==calculated));
  reset.hidden=!manual;reset.style.display=manual?'':'none';
  const hasStock=Number(val('packed_pieces'))>0;
  expiry.required=hasStock;
  field('quality_note').required=hasStock;
  field('quality_release').required=hasStock;
}
function refresh(){
  const product=products[val('product_id')],spec=document.getElementById('prod-spec');
  spec.textContent=product?'配方 '+product.recipe_code+' · '+display.decimal(product.piece_weight_g)+' g/块 · '+(product.pieces_per_box||'未配置')+' 块/盒 · '+(product.pieces_per_carton||'未配置')+' 块/箱 · 档案保质期 '+(product.shelf_life_months||'未配置')+' 月':'选择商品后查看实际规格。';
  refreshExpiry(product);
  try{
    if(!product)throw Error('请先选择商品');
    lastPack=packed(val('carton_count'),val('loose_boxes'),val('loose_pieces'),product.pieces_per_carton,product.pieces_per_box);
    const good=/^\d+$/.test(val('good_pieces'))?BigInt(val('good_pieces')):null;
    document.getElementById('prod-pack-total').textContent='包装合计 '+lastPack+' 块'+(good!==null?' · 未包装/未入库合格 '+(good>=lastPack?good-lastPack:'数量超出合格块数')+' 块':'')+(val('packed_pieces')&&String(lastPack)!==val('packed_pieces')?' · 与填入的入库块数不一致':'');
  }catch(e){lastPack=null;document.getElementById('prod-pack-total').textContent=e.message;}
  const summary=new Map();let crush=0n,food=0n;
  for(const kind of kinds)for(const row of allRows(kind)){
    const field=row.querySelector('[data-allocated]'),mat=row.querySelector('[data-material]')?.value;
    try{
      const n=amount(row.querySelector('[data-qty]').value,row.querySelector('[data-unit]').value);
      if(kind==='crush'){crush+=n;continue;}
      if(mat){if(kind!=='pack')food+=n;const prev=summary.get(mat)||{first:0n,second:0n,pack:0n};prev[kind]+=n;summary.set(mat,prev);}
      let a=0n,totalOk=true;
      for(const el of row.querySelectorAll('[data-alloc-qty]')){try{a+=scaled(el.value);}catch{totalOk=false;}}
      field.textContent='实际称重 '+display.quantity(format(n),kind==='pack'?'pcs':'g')+' / 已分配 '+display.quantity(format(a),kind==='pack'?'pcs':'g')+' '+(kind==='pack'?'个':'g')+(totalOk&&n===a?' · 一致':' · 待核对');
      field.classList.toggle('prod-mismatch',!totalOk||n!==a);
    }catch{if(field){field.textContent='请填写本次实际数量及分配明细';field.classList.remove('prod-mismatch');}}
  }
  const box=document.getElementById('prod-summary');box.replaceChildren();
  box.append(element('p',{},'本批内部碎料合计：'+display.scaled(crush)+' g（不扣库存）'));
  try{
    const re=amount(val('reweighed_qty'),val('reweighed_unit'));
    box.append(element('p',{class:re===crush?'muted':'prod-mismatch'},'复称与碎料差（复称－碎料）：'+display.scaled(re-crush)+' g，仅供核对，不是实测损耗。'));
  }catch{}
  box.append(element('p',{},'外部食品原料合计：'+display.jin(food)+' 斤（不包含碎料及包材）'));
  if(val('loss_qty')!==''){
    try{const l=lossRate(amount(val('loss_qty'),val('loss_unit'),true),food);if(l!==null)box.append(element('p',{},'实际损耗率：'+l+'%（实测损耗 / 食品原料投入）'));}
    catch(e){box.append(element('p',{class:'prod-mismatch'},e.message));}
  }
  for(const [id,c]of summary){
    const m=catalog[id],isPack=Number(m?.type)===2,total=c.first+c.second+c.pack;
    box.append(element('div',{class:'prod-summary-line'},(m?.name||id)+'：'+(isPack?display.quantity(format(total),'pcs')+' 个':display.jin(total)+' 斤（初次 '+display.jin(c.first)+' 斤，追加 '+display.jin(c.second)+' 斤）')));
  }
}
for(const kind of kinds){
  const old=cfg.old[kind];const rows=old&&typeof old==='object'?Object.values(old):[];
  const start=rows.length?rows:(kind==='pack'?[]:[{}]);
  start.forEach(row=>addRow(kind,row));
}
form.querySelectorAll('[data-add]').forEach(b=>b.addEventListener('click',()=>addRow(b.dataset.add)));
for(const container of form.querySelectorAll('[data-static-evidence]'))installPreview(container,container.querySelector('input[type=file]'),container.querySelector('[data-photo-count]'));
const expiryInput=field('expires_on'),expiryMode=field('expiry_mode'),expiryReset=document.getElementById('prod-reset-expiry');
if(expiryInput&&expiryMode&&expiryReset){
  const manual=()=>{expiryMode.value='manual';};
  expiryInput.addEventListener('input',manual);
  expiryInput.addEventListener('change',manual);
  expiryReset.addEventListener('click',()=>{expiryMode.value='auto';refresh();});
}
form.addEventListener('input',event=>{
  if(expiryMode&&['product_id','produced_on'].includes(event.target.name))expiryMode.value='auto';
  refresh();
});
form.addEventListener('change',event=>{
  const name=event.target.name;
  if(expiryMode&&['product_id','produced_on'].includes(name))expiryMode.value='auto';
  for(const kind of kinds){if(name!==defaults[kind])continue;for(const row of allRows(kind)){const date=row.querySelector('[data-used-on]');if(date.dataset.autoDate==='1'){date.value=val(name);refreshLots(row);}}}
  if(name==='sugar_material_id'){for(const row of allRows('second')){const mat=row.querySelector('[data-material]');if(!mat.value){mat.value=val(name);refreshLots(row);}}}
  refresh();
});
document.getElementById('use-pack-total').addEventListener('click',()=>{if(lastPack===null){alert('请先核对包装规格和数量');return;}field('packed_pieces').value=String(lastPack);refresh();});
let sent=false;
form.addEventListener('submit',event=>{
  if(sent){event.preventDefault();return;}
  const total=Array.from(form.querySelectorAll('input[type=file]')).reduce((n,f)=>n+f.files.length,0);
  if(total>60){event.preventDefault();alert('每单最多60张工作照，请核对上传数量');return;}
  if(!confirm('确认实际称重、来源批次和合格包装数量均已核实？本次将一次性扣减原料及包材，并增加成品库存。')){event.preventDefault();return;}
  sent=true;const btn=document.getElementById('prod-submit');btn.disabled=true;btn.textContent='正在确认…';
});
window.addEventListener('pageshow',()=>{sent=false;const btn=document.getElementById('prod-submit');btn.disabled=false;btn.textContent='确认完工并过账';});
refresh();
})();
