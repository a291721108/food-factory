(function(){
'use strict';
const form=document.getElementById('trace-action');if(!form)return;
const all=document.getElementById('trace-select-all'),items=Array.from(form.querySelectorAll('.trace-item-select')).filter(x=>!x.disabled);
const action=document.getElementById('trace-action-type'),help=document.getElementById('trace-action-help'),count=document.getElementById('trace-select-count'),submit=document.getElementById('trace-action-submit');
const messages={print:'首次打印无需原因；重印须只用于相同实物，确认旧标签已处理。',activate:'仅确认实际已贴码、现场核对无误的待贴码单品。请先发布该批公开资料。',void:'填写真实作废原因，确认原标签已撤下或明确不再使用；作废码永久失效。',replace:'仅对尚未补码的作废记录操作；新码对应相同实物序号，须重新打印和实际贴码。'};
function sync(){const n=items.filter(x=>x.checked).length;if(count)count.textContent='已选 '+n+' 个';if(all){all.checked=n>0&&n===items.length;all.indeterminate=n>0&&n<items.length;}if(submit)submit.disabled=n===0;if(help&&action)help.textContent=messages[action.value]||'';}
if(all)all.addEventListener('change',()=>{items.forEach(x=>x.checked=all.checked);sync();});
items.forEach(x=>x.addEventListener('change',sync));if(action)action.addEventListener('change',sync);
form.addEventListener('submit',e=>{if(!items.some(x=>x.checked)){e.preventDefault();return;}if(!confirm('确认对选中的单品执行此操作，并已核实实际实物？'))e.preventDefault();});
sync();
})();
