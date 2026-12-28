const assert=require('node:assert/strict');
const {quote,calculate,format}=require('../../public/biscuit/orders.js');
const s={piece_weight_g:'100.000',piece_price_snapshot:'5.0000',pieces_per_box:6,pieces_per_carton:60};
let n=0;
function check(name,fn){fn();n++;console.log('PASS '+name);}
check('100斤, 500块, 实际20元/斤',()=>{
    const x=calculate(s,'斤','100','20');
    assert.equal(x.pieces,500n);assert.equal(format(x.weight,3),'50000.000');assert.equal(format(x.reference,4),'25.0000');assert.equal(format(x.amount,2),'2000.00');
});
check('块参考价',()=>assert.equal(format(quote(s,'块').price,4),'5.0000'));
check('盒参考价和块数',()=>{
    const x=calculate(s,'盒','2','30');assert.equal(x.pieces,12n);assert.equal(format(x.amount,2),'60.00');
});
check('箱参考价和块数',()=>{
    const x=calculate(s,'箱','3','300');assert.equal(x.pieces,180n);assert.equal(format(x.weight,3),'18000.000');assert.equal(format(x.amount,2),'900.00');
});
check('整块严格校验',()=>assert.throws(()=>calculate(s,'斤','0.1','25'),/完整/));
check('允许有小数的合法斤数',()=>assert.equal(calculate(s,'斤','0.2','25').pieces,1n));
check('非整盒拒绝',()=>assert.throws(()=>calculate(s,'盒','1.5','30'),/整数/));
check('无盒配置拒绝',()=>assert.throws(()=>quote({...s,pieces_per_box:null},'盒'),/没有配置/));
check('无箱配置拒绝',()=>assert.throws(()=>quote({...s,pieces_per_carton:null},'箱'),/没有配置/));
check('75g 每斤非整数，3斤合法',()=>assert.equal(calculate({...s,piece_weight_g:'75.000'},'斤','3','33.3333').pieces,20n));
check('75g 每斤非整数，1斤拒绝',()=>assert.throws(()=>calculate({...s,piece_weight_g:'75.000'},'斤','1','33.3333'),/完整/));
check('参考斤价四舍五入4位',()=>assert.equal(format(quote({...s,piece_weight_g:'75.000'},'斤').price,4),'33.3333'));
check('金额半入0.005元',()=>assert.equal(format(calculate(s,'斤','0.2','0.0250').amount,2),'0.01'));
check('金额0.00498元舍入',()=>assert.equal(format(calculate(s,'斤','0.2','0.0249').amount,2),'0.00'));
check('零成交价允许',()=>assert.equal(calculate(s,'块','1','0').amount,0n));
check('负数量拒绝',()=>assert.throws(()=>calculate(s,'块','-1','5')));
check('零数量拒绝',()=>assert.throws(()=>calculate(s,'块','0','5')));
check('科学记数法拒绝',()=>assert.throws(()=>calculate(s,'块','1e2','5')));
check('成交价超过4位小数拒绝',()=>assert.throws(()=>calculate(s,'块','1','5.00001')));
check('大金额超限拒绝',()=>assert.throws(()=>calculate(s,'块','1000000','99999999999999.9999'),/金额/));
check('块数上限拒绝',()=>assert.throws(()=>calculate({...s,pieces_per_carton:100000},'箱','1001','1'),/超出/));
check('大金额定点精度',()=>{
    const x=calculate(s,'块','1000000','99999999.9999');assert.equal(format(x.amount,2),'99999999999900.00');
});
console.log(n+' order math cases passed');
