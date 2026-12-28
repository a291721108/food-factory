'use strict';
// Numeric preview only. The PHP service calculates and validates the persisted values.
(function () {
  function pricing(w,p,b,mode,c) {
    if (!Number.isFinite(w)||w<=0||w>1000000||!Number.isFinite(p)||p<0||p>1000000) return {rows:[],hint:'请输入有效的单块净重及售价。'};
    const weightMg=Math.round(w*1000), priceScaled=Math.round(p*10000);
    if(weightMg<=0) return {rows:[],hint:'请输入有效的单块净重及售价。'};
    const cattyScaled=Math.floor((priceScaled*500000+Math.floor(weightMg/2))/weightMg);
    const rows=[['块',1,weightMg/1000,priceScaled/10000],['斤',500000/weightMg,500,cattyScaled/10000]];
    let hint='';
    if (!Number.isInteger(Math.round((500/w)*1e9)/1e9)) hint='按斤换算可能不是整块；后续下单时会要求确认完整包装数量。';
    const validBox=Number.isInteger(b)&&b>0&&b<=10000;
    if (validBox) rows.push(['盒',b,weightMg*b/1000,priceScaled*b/10000]);
    if (Number.isFinite(c)&&c>0) {
      const n=mode==='boxes'? c*b:c;
      if (mode==='boxes'&&!validBox) hint='按盒装箱必须填写每盒块数。';
      else if (Number.isInteger(c)&&Number.isInteger(n)&&n>0&&n<=100000) rows.push(['箱',n,weightMg*n/1000,priceScaled*n/10000]);
      else hint='装箱数量无效或每箱总块数超过100000。';
    }
    return {rows,hint};
  }
  if (typeof module!=='undefined'&&module.exports) { module.exports=pricing; return; }
  const $=id=>document.getElementById(id);
  const type=$('material-type');
  if(type) {const update=()=>{$('material-unit').textContent=type.value==='2'?'个 (pcs)':'克 (g)';};type.addEventListener('change',update);update();}
  if($('product-config')){
    const ids=['piece_weight_g','unit_price','pieces_per_box','carton_mode','carton_count'];
    const update=()=>{
      const val=id=>$(id).value;
      const v=id=>val(id)===''?NaN:Number(val(id));
      const result=pricing(v(ids[0]),v(ids[1]),v(ids[2]),val(ids[3]),v(ids[4]));
      const body=$('price-preview'); body.replaceChildren();
      if(!result.rows.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=4;td.textContent=result.hint;tr.append(td);body.append(tr);}
      for(const [unit,pieces,weight,price] of result.rows){
        const tr=document.createElement('tr');
        for(const value of [unit,Number.isInteger(pieces)?pieces:pieces.toFixed(4)+'（参考）',weight.toLocaleString('zh-CN',{maximumFractionDigits:3}),price.toFixed(4)]){
          const td=document.createElement('td');td.textContent=value;tr.append(td);
        } body.append(tr);
      }
      $('price-hint').textContent=result.hint||'订单允许修改实际成交价；最终由后端校验并计算。';
    };
    ids.forEach(id=>$(id).addEventListener('input',update));
    $('carton_mode').addEventListener('change',update);update();
    const file=$('product-image'),img=$('image-preview');let previewUrl;
    file.addEventListener('change',()=>{
      if(previewUrl) URL.revokeObjectURL(previewUrl);
      if(!file.files[0]) return;
      previewUrl=URL.createObjectURL(file.files[0]);img.src=previewUrl;img.hidden=false;
    });
  }
  document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!confirm(form.dataset.confirm))event.preventDefault();}));
  document.querySelectorAll('form[data-foundation-form]').forEach(form=>form.addEventListener('submit',event=>{
    if(form.dataset.sent==='1'){event.preventDefault();return;}
    form.dataset.sent='1';const btn=form.querySelector('button[type=submit]');if(btn){btn.disabled=true;btn.textContent='保存中…';}
  }));
  window.addEventListener('pageshow',()=>{
    document.querySelectorAll('form[data-foundation-form]').forEach(form=>{form.dataset.sent='0';const btn=form.querySelector('button[type=submit]');if(btn&&btn.disabled){btn.disabled=false;btn.textContent='保存';}});
  });
  const menu=$('menu-toggle');
  if(menu) menu.addEventListener('click',()=>{const open=$('sidebar').classList.toggle('open');menu.setAttribute('aria-expanded',String(open));});
})();
