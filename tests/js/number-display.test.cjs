const assert=require('node:assert/strict');
const n=require('../../public/biscuit/number-display.js');
const tests=[
 ['整数补齐两位',()=>assert.equal(n.decimal('55000.000'),'55000.00')],
 ['四舍五入且进位',()=>assert.equal(n.decimal('99.995'),'100.00')],
 ['负数四舍五入',()=>assert.equal(n.decimal('-12.345'),'-12.35')],
 ['不产生负零',()=>assert.equal(n.decimal('-0.001'),'0.00')],
 ['大数不丢失精度',()=>assert.equal(n.decimal('999999999999999.995'),'1000000000000000.00')],
 ['缺失不显示成零',()=>assert.equal(n.decimal(null,'未记录'),'未记录')],
 ['库存毫克精确显示',()=>assert.equal(n.scaled(10005n),'10.01')],
 ['四位售价显示两位',()=>assert.equal(n.scaled(12345n,4),'1.23')],
 ['原料合计55000克等于110斤',()=>assert.equal(n.jin(55000000n),'110.00')],
 ['500克等于1斤',()=>assert.equal(n.jin(500000n),'1.00')],
 ['斤换算四舍五入',()=>{assert.equal(n.jin(2499n),'0.00');assert.equal(n.jin(2500n),'0.01');assert.equal(n.jin(752500n),'1.51');}],
 ['先汇总后舍入',()=>assert.equal(n.jin(1250n+1250n),'0.01')],
 ['包材整数',()=>assert.equal(n.quantity('600.000','pcs'),'600')],
 ['历史非整数包材仍显示异常',()=>assert.equal(n.quantity('1.500','pcs'),'1.50')],
 ['高精度输入不回写舍入',()=>{assert.equal(n.input('0.001'),'0.001');assert.equal(n.input('5.1234'),'5.1234');assert.equal(n.input('5.1200'),'5.12');assert.equal(n.input(''),'');}],
];
for(const [name,fn] of tests){fn();console.log('PASS',name);}
console.log(tests.length+' display cases passed');
