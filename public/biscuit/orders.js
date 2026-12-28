(function () {
    'use strict';
    const MAX_PIECES=100000000n, MAX_CENTS=999999999999999999n, MAX_WEIGHT=999999999999999999n, MAX_Q=1000000000n;
    const fail=m=>{throw new Error(m);};
    function scaled(v,scale,digits=14) {
        v=String(v??'');
        if(!new RegExp('^\\d{1,'+digits+'}(?:\\.\\d{1,'+scale+'})?$').test(v)) fail('请输入有效的小数，最多'+scale+'位小数。');
        const [a,b='']=v.split('.');
        return BigInt(a+b.padEnd(scale,'0'));
    }
    function format(v,scale) {
        const s=String(v).padStart(scale+1,'0');
        return s.slice(0,-scale)+'.'+s.slice(-scale);
    }
    function quote(s,unit) {
        const w=scaled(s.piece_weight_g,3,7),p=scaled(s.piece_price_snapshot,4,7);
        const b=s.pieces_per_box==null?null:BigInt(s.pieces_per_box),c=s.pieces_per_carton==null?null:BigInt(s.pieces_per_carton);
        if(w<1n||w>1000000000n||p>10000000000n||(b!==null&&(b<1n||b>10000n))||(c!==null&&(c<1n||c>100000n))) fail('商品规格或售价超出允许范围。');
        if(unit==='斤') return {weight:500000n,pieces:500000n%w===0n?500000n/w:null,price:(p*500000n+w/2n)/w};
        const n=unit==='块'?1n:unit==='盒'?b:unit==='箱'?c:null;
        if(n===null) fail('该商品没有配置这个购买单位。');
        return {weight:w*n,pieces:n,price:p*n};
    }
    function calculate(s,unit,quantity,actual) {
        const u=quote(s,unit),q=scaled(quantity,3,7),w=scaled(s.piece_weight_g,3,7);
        if(q<1n||q>MAX_Q) fail('数量必须大于0且不超过1000000。');
        let pieces,weight;
        if(unit==='斤') {
            weight=q*500n;
            if(weight%w!==0n) fail('斤数不能换算为完整的块数，请调整购买数量。');
            pieces=weight/w;
        } else {
            if(q%1000n!==0n) fail('按块、盒、箱购买时数量必须是整数。');
            pieces=q/1000n*u.pieces;
            weight=pieces*w;
        }
        if(pieces<1n||pieces>MAX_PIECES||weight>MAX_WEIGHT) fail('明细块数或重量超出允许范围。');
        const p=scaled(actual,4,14),amount=(q*p+50000n)/100000n;
        if(amount>MAX_CENTS) fail('订单金额超出允许范围。');
        return {pieces,weight,amount,reference:u.price};
    }
    if(typeof module!=='undefined'&&module.exports) module.exports={scaled,format,quote,calculate};
    if(typeof document==='undefined') return;
    const display=globalThis.BiscuitNumber;
    document.querySelectorAll('[data-order-form]').forEach(form=>{
        const config=JSON.parse(form.dataset.config),customers=config.customers,products=config.products,snapshots=config.snapshots;
        const rows=form.querySelector('[data-order-rows]'),template=form.querySelector('[data-line-template]');
        const add=form.querySelector('[data-add-line]'),submit=form.querySelector('[data-order-submit]');
        let index=0;
        const own=(obj,key)=>Object.prototype.hasOwnProperty.call(obj,key)?obj[key]:null;
        const scalar=v=>typeof v==='string'||typeof v==='number'?String(v):'';
        const options=(select,list,selected)=>{
            select.replaceChildren();
            list.forEach(([value,label])=>{
                const option=document.createElement('option');
                option.value=String(value); option.textContent=label; select.append(option);
            });
            select.value=String(selected??'');
            if(select.selectedIndex<0) select.selectedIndex=0;
        };
        const populateContact=()=>{
            const customer=own(customers,form.querySelector('[data-customer]').value);
            for(const k of ['contact','phone','address']) form.elements['customer_'+k].value=customer?customer[k]??'':'';
        };
        form.querySelector('[data-customer]').addEventListener('change',populateContact);
        const source=row=>{
            const id=row.querySelector('[data-line-id]').value, product=row.querySelector('[data-product]').value;
            const previous=own(snapshots,id);
            return previous&&String(previous.id)===product?previous:own(products,product);
        };
        function setUnits(row,preferred,resetPrice) {
            const s=source(row),unit=row.querySelector('[data-unit]');
            const valid=s?['块','斤',...(s.pieces_per_box!=null?['盒']:[]),...(s.pieces_per_carton!=null?['箱']:[])]:[];
            options(unit,valid.length?valid.map(v=>[v,v]):[['','先选择商品']],valid.includes(preferred)?preferred:(valid[0]??''));
            if(resetPrice) {
                const price=row.querySelector('[data-price]');
                try {price.value=s?display.input(format(quote(s,unit.value).price,4)):'';}catch(e){price.value='';}
            }
        }
        function renderRow(row) {
            const s=source(row),unit=row.querySelector('[data-unit]').value, qty=row.querySelector('[data-qty]').value,
                price=row.querySelector('[data-price]').value, error=row.querySelector('[data-line-error]');
            const write=(k,v)=>row.querySelector('[data-'+k+']').textContent=v;
            write('pieces','—');write('weight','—');write('amount','—');write('reference','—');error.textContent='';
            if(!s) {write('spec','请选择有效的商品SKU');return null;}
            const previous=own(snapshots,row.querySelector('[data-line-id]').value);
            write('spec',s.recipe_code+' · '+s.flavor+' · '+display.decimal(s.piece_weight_g)+'g/块'+(s.pieces_per_box?' · '+s.pieces_per_box+'块/盒':'')+(s.pieces_per_carton?' · '+s.pieces_per_carton+'块/箱':'')+(previous&&String(previous.id)===String(s.id)?' · 历史快照':''));
            try {
                write('reference',display.scaled(quote(s,unit).price,4));
                if(!qty||!price) return null;
                const c=calculate(s,unit,qty,price);
                write('pieces',String(c.pieces));write('weight',display.scaled(c.weight,3));write('amount',format(c.amount,2));
                return c;
            } catch(e) {error.textContent=e.message;return null;}
        }
        function refresh() {
            const items=[...rows.querySelectorAll('[data-line]')];
            let ok=items.length>0, pieces=0n, weight=0n, amount=0n;
            items.forEach((row,i)=>{
                row.querySelector('[data-line-number]').textContent='商品 '+(i+1);
                row.querySelector('[data-remove-line]').disabled=items.length<=1;
                const result=renderRow(row);
                if(!result) ok=false;
                else {pieces+=result.pieces;weight+=result.weight;amount+=result.amount;}
            });
            if(amount>MAX_CENTS) ok=false;
            form.querySelector('[data-total-pieces]').textContent=ok?String(pieces):'—';
            form.querySelector('[data-total-weight]').textContent=ok?display.scaled(weight,3):'—';
            form.querySelector('[data-total-amount]').textContent=amount>MAX_CENTS?'金额超限':ok?format(amount,2):'—';
            add.disabled=items.length>=50;
            // Backend remains authoritative; a form error can still be submitted for server validation.
            submit.disabled=form.dataset.sent==='1';
        }
        function append(initial={}) {
            if(rows.children.length>=50)return;
            if(!initial||typeof initial!=='object') initial={};
            const frag=template.content.cloneNode(true),row=frag.querySelector('[data-line]'),i=index++;
            const fields={id:'data-line-id',product_id:'data-product',sale_unit:'data-unit',quantity:'data-qty',unit_price:'data-price'};
            Object.entries(fields).forEach(([name,selector])=>row.querySelector('['+selector+']').name='items['+i+']['+name+']');
            const id=scalar(initial.id),selected=scalar(initial.product_id),previous=own(snapshots,id);
            row.querySelector('[data-line-id]').value=id;
            const list=[['','请选择商品']];
            Object.values(products).forEach(s=>list.push([String(s.id),s.product_name+' · '+s.sku_code]));
            if(previous){
                const existing=list.find(item=>item[0]===String(previous.id));
                if(existing) existing[1]=previous.product_name+' · '+previous.sku_code+'（本单快照）';
                else list.push([String(previous.id),previous.product_name+' · '+previous.sku_code+'（本单快照）']);
            }
            options(row.querySelector('[data-product]'),list,selected);
            row.querySelector('[data-qty]').value=initial.sale_unit==='斤'?display.input(scalar(initial.quantity)):scalar(initial.quantity).replace(/^(\d+)\.0+$/,'$1');
            row.querySelector('[data-price]').value=display.input(scalar(initial.unit_price));
            setUnits(row,scalar(initial.sale_unit),false);
            rows.append(frag);
        }
        (Array.isArray(config.rows)?config.rows:[]).slice(0,50).forEach(append);
        if(!rows.children.length)append();
        add.addEventListener('click',()=>{append();refresh();});
        rows.addEventListener('change',e=>{
            const row=e.target.closest('[data-line]');
            if(!row)return;
            if(e.target.matches('[data-product]'))setUnits(row,'块',true);
            if(e.target.matches('[data-unit]'))setUnits(row,e.target.value,true);
            refresh();
        });
        rows.addEventListener('input',e=>{if(e.target.matches('[data-qty],[data-price]'))refresh();});
        rows.addEventListener('click',e=>{
            const row=e.target.closest('[data-line]');
            if(!row)return;
            const remove=e.target.closest('[data-remove-line]');
            if(remove&&!remove.disabled){row.remove();refresh();return;}
            if(e.target.closest('[data-reset-price]')){setUnits(row,row.querySelector('[data-unit]').value,true);refresh();}
        });
        form.addEventListener('submit',e=>{
            if(form.dataset.sent==='1'){e.preventDefault();return;}
            form.dataset.sent='1';submit.disabled=true;submit.textContent='保存中…';
        });
        window.addEventListener('pageshow',()=>{form.dataset.sent='0';submit.textContent='保存订单';refresh();});
        refresh();
    });
})();
