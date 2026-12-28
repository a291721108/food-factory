(function () {
    'use strict';
    function difference(start, end, comparable) {
        if (!comparable || !/^\d{1,12}(\.\d{1,3})?$/.test(start) || !/^\d{1,12}(\.\d{1,3})?$/.test(end)) return null;
        const milli = v => {
            const [whole, part=''] = v.split('.');
            return BigInt(whole)*1000n + BigInt(part.padEnd(3,'0'));
        };
        const d = milli(end)-milli(start);
        if (d < 0n) return null;
        return String(d/1000n)+'.'+String(d%1000n).padStart(3,'0');
    }
    if (typeof module !== 'undefined' && module.exports) module.exports={difference};
    if (typeof document === 'undefined') return;
    document.querySelectorAll('form[data-ledger-form]').forEach(form=>{
        const button=form.querySelector('button[type=submit]');
        form.addEventListener('submit',event=>{
            if(form.dataset.sent==='1'){event.preventDefault();return;}
            form.dataset.sent='1';
            if(button){button.disabled=true;button.textContent='保存中…';}
        });
        window.addEventListener('pageshow',()=>{
            form.dataset.sent='0';
            if(button){button.disabled=false;button.textContent='保存记录';}
        });
    });
    document.querySelectorAll('[data-repeater]').forEach(section => {
        const rows=section.querySelector('[data-rows]'), add=section.querySelector('[data-add]'), template=section.querySelector('template');
        let index=0;
        rows.querySelectorAll('[name]').forEach(input => {
            const match=input.name.match(/\[(\d+)\]/);
            if(match) index=Math.max(index,Number(match[1])+1);
        });
        function refresh() {
            const children=rows.querySelectorAll('[data-repeat-row]');
            if(add) add.disabled=children.length>=20;
            children.forEach(row=>{
                const remove=row.querySelector('[data-remove]');
                if(remove) remove.disabled=section.dataset.repeater==='meters' && children.length<=1;
                const preview=row.querySelector('[data-difference]');
                if(preview) {const value=difference(row.querySelector('[data-start]').value,row.querySelector('[data-end]').value,row.querySelector('[data-comparable]').value==='1');preview.textContent=globalThis.BiscuitNumber.decimal(value,'—（不可计算）');}
            });
        }
        if(add) add.addEventListener('click',()=>{
            if(rows.children.length>=20) return;
            const fragment=template.content.cloneNode(true);
            fragment.querySelectorAll('[name]').forEach(el=>el.name=el.name.replace('__INDEX__',String(index)));
            index++;
            rows.append(fragment);
            refresh();
        });
        rows.addEventListener('click',e=>{
            const button=e.target.closest('[data-remove]');
            if(button && !button.disabled && section.dataset.locked!=='1') {button.closest('[data-repeat-row]').remove();refresh();}
        });
        rows.addEventListener('input',refresh);
        rows.addEventListener('change',refresh);
        refresh();
    });
})();
