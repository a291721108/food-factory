(function(){
  'use strict';
  function decimal(v,scale=3){
    if(!/^\d{1,7}(?:\.\d{1,3})?$/.test(String(v??'')))throw Error('数量格式不正确，最多3位小数');
    const [i,d='']=String(v).split('.');return BigInt(i)*10n**BigInt(scale)+BigInt(d.padEnd(scale,'0'));
  }
  function calculate(line,unit,quantity){
    const w=decimal(line.piece_weight_g),q=decimal(quantity);
    if(w<1n||w>1000000000n||q<1n||q>1000000000n)throw Error('规格或实际发货数量不正确');
    let pieces;
    if(unit==='斤'){
      const mg=q*500n;if(mg%w!==0n)throw Error('斤数不能换算为完整包装块数');
      pieces=mg/w;
    }else{
      const f=unit==='块'?1n:unit==='盒'?BigInt(line.pieces_per_box||0):unit==='箱'?BigInt(line.pieces_per_carton||0):0n;
      if(f<1n||f>(unit==='盒'?10000n:100000n)||q%1000n!==0n)throw Error('未配置该单位，或块/盒/箱数量不是整数');
      pieces=q/1000n*f;
    }
    if(pieces<1n||pieces>100000000n)throw Error('实际发货块数超限');
    return {pieces,weight:pieces*w};
  }
  function eligible(lot,lineId,date){
    return !!(lot&&date&&lot.lines.map(String).includes(String(lineId))&&Number(lot.remain)>0&&lot.stocked_date&&lot.produced_on&&lot.expires_on&&lot.stocked_date<=date&&lot.produced_on<=date&&lot.expires_on>=date);
  }
  function check(rows,lines,lots,date){
    const byLine=new Map(),byStock=new Map(),errors=[],results=[];let total=0n,weight=0n;
    for(const [i,row] of rows.entries()){
      const line=lines[String(row.order_item_id)],lot=lots[String(row.stock_id)];
      let message='',calc=null;
      try{
        if(!line)throw Error('请选择订单商品');
        if(!eligible(lot,row.order_item_id,date))throw Error('请选择当前日期有效且匹配的实际成品批次');
        calc=calculate(line,row.sale_unit,row.quantity);
        const nl=(byLine.get(String(line.id))||0n)+calc.pieces,ns=(byStock.get(String(lot.id))||0n)+calc.pieces;
        byLine.set(String(line.id),nl);byStock.set(String(lot.id),ns);
        total+=calc.pieces;weight+=calc.weight;
        if(nl>BigInt(line.remaining))message='该订单商品累计超出待发货数量';
        if(ns>BigInt(lot.remain))message+=(message?'；':'')+'该库存批次累计超出余额';
      }catch(e){message=e.message;}
      if(message)errors.push({index:i,message});
      results.push({calc,message});
    }
    return {ok:rows.length>0&&errors.length===0,total,weight,results,errors,byLine,byStock};
  }
  if(typeof module!=='undefined'&&module.exports)module.exports={calculate,eligible,check};
  if(typeof document==='undefined')return;
  const form=document.getElementById('shipment-form'),config=document.getElementById('ship-config');if(!form||!config)return;
  const cfg=JSON.parse(config.textContent),fmt=globalThis.BiscuitNumber,
    lines=Object.fromEntries(cfg.lines.map(l=>[String(l.id),l])),lots=Object.fromEntries(cfg.lots.map(s=>[String(s.id),s]));
  const list=document.getElementById('ship-rows'),submit=document.getElementById('ship-submit'),summary=document.getElementById('ship-summary'),add=document.getElementById('ship-add');
  let counter=0,sent=false;
  const field=name=>form.elements.namedItem(name);
  const date=()=>field('shipped_on').value;
  const node=(tag,text='',attrs={})=>{const n=document.createElement(tag);if(text)n.textContent=text;for(const [k,v] of Object.entries(attrs))n.setAttribute(k,v);return n;};
  const label=(text,control)=>{const n=node('label','',{class:'field'});n.append(document.createTextNode(text),control);return n;};
  const options=(s,values,keep)=>{s.replaceChildren(...values.map(([v,label])=>node('option',label,{value:v})));s.value=String(keep??'');};
  const currentRows=()=>Array.from(list.children);
  function refreshLots(row,keep){
    const id=row.querySelector('[data-line]').value,sel=row.querySelector('[data-lot]');
    const values=[['','请选择实际批次'],...cfg.lots.filter(l=>eligible(l,id,date())).map(l=>[l.id,l.batch_no+' · 可用 '+l.remain+' 块 · 到期 '+l.expires_on])];
    if(keep&&!values.some(x=>String(x[0])===String(keep)))values.push([String(keep),'原选择 #'+keep+'（当前不可用，请核对）']);
    options(sel,values,keep||'');
  }
  function refreshUnits(row,keep){
    const line=lines[row.querySelector('[data-line]').value],sel=row.querySelector('[data-unit]');
    const values=line?['块','斤',...(line.pieces_per_box?['盒']:[]),...(line.pieces_per_carton?['箱']:[])]:['块'];
    options(sel,values.map(v=>[v,v]),values.includes(keep)?keep:values[0]);
  }
  function addRow(initial={}){
    if(list.children.length>=100)return;
    const prefix='lines['+(counter++)+']',row=node('article','',{class:'prod-row'}),head=node('div','',{class:'prod-head'}),title=node('strong','实际发货明细',{ 'data-title':'1'});
    const del=node('button','移除',{type:'button',class:'btn'});head.append(title,del);row.append(head);
    const grid=node('div','',{class:'ship-grid'});
    const l=node('select','',{name:prefix+'[order_item_id]',required:'','data-line':'1'});
    const lot=node('select','',{name:prefix+'[stock_id]',required:'','data-lot':'1'});
    const u=node('select','',{name:prefix+'[sale_unit]',required:'','data-unit':'1'});
    const q=node('input','',{name:prefix+'[quantity]',required:'',inputmode:'decimal',maxlength:'11','data-qty':'1'});
    options(l,[['','请选择订单商品'],...cfg.lines.map(x=>[x.id,x.product_name+' · '+x.recipe_code+' · 明细#'+x.id+' · 待发 '+x.remaining+' 块'])],initial.order_item_id||(cfg.lines.length===1?cfg.lines[0].id:''));
    if(initial.order_item_id&&!l.value){l.append(node('option','原订单明细已不可选',{value:initial.order_item_id}));l.value=initial.order_item_id;}
    q.value=initial.sale_unit==='斤'?fmt.input(initial.quantity):String(initial.quantity??'').replace(/^(\d+)\.0+$/,'$1');
    grid.append(label('订单商品',l),label('实际成品批次',lot),label('发货单位',u),label('实际发货数量',q));
    row.append(grid,node('div','待填写实际发货数量',{class:'prod-allocated','data-result':'1'}));
    list.append(row);refreshUnits(row,initial.sale_unit||'块');refreshLots(row,initial.stock_id);
    l.addEventListener('change',()=>{refreshUnits(row,'块');refreshLots(row,'');refresh();});
    del.addEventListener('click',()=>{if(list.children.length===1)return;row.remove();refresh();});
    refresh();
  }
  function refresh(){
    const children=currentRows();
    const values=children.map(row=>({order_item_id:row.querySelector('[data-line]').value,stock_id:row.querySelector('[data-lot]').value,sale_unit:row.querySelector('[data-unit]').value,quantity:row.querySelector('[data-qty]').value}));
    const result=check(values,lines,lots,date());
    children.forEach((row,i)=>{
      row.querySelector('[data-title]').textContent='发货明细 '+(i+1);
      const x=result.results[i],out=row.querySelector('[data-result]');
      out.textContent=(x.calc?'折算 '+x.calc.pieces+' 块 · '+fmt.jin(x.calc.weight)+' 斤（标称）':'')+(x.message?' · '+x.message:'');
      out.classList.toggle('prod-mismatch',!!x.message);
    });
    summary.replaceChildren(node('strong',result.ok?'本次实际发货：'+result.total+' 块 · '+fmt.jin(result.weight)+' 斤（标称）':'请核对全部发货商品、来源批次和数量。'));
    for(const [id,n] of result.byLine){
      const line=lines[id],left=BigInt(line.remaining)-n;
      summary.append(node('div',line.product_name+' · 本次 '+n+' 块 · 发货后'+(left>=0n?'待发 '+left+' 块':'超发 '+(-left)+' 块'),{class:'prod-summary-line'}));
    }
    add.disabled=children.length>=100;
    submit.disabled=sent||!result.ok;
    return result;
  }
  const old=cfg.old&&typeof cfg.old==='object'?Object.values(cfg.old):[];
  (old.length?old:[{}]).forEach(addRow);
  add.addEventListener('click',()=>addRow());
  field('shipped_on').addEventListener('change',()=>{currentRows().forEach(row=>refreshLots(row,row.querySelector('[data-lot]').value));refresh();});
  list.addEventListener('input',refresh);list.addEventListener('change',refresh);
  form.addEventListener('submit',e=>{if(sent||!refresh().ok){e.preventDefault();return;}
    if(!confirm('确认实际发货已发生？本次将扣减所选成品库存，并更新订单履约状态。')){e.preventDefault();return;}
    sent=true;submit.disabled=true;submit.textContent='正在确认…';
  });
  window.addEventListener('pageshow',()=>{sent=false;submit.textContent='确认发货并扣库存';refresh();});
  refresh();
})();
