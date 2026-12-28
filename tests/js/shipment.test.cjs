const assert=require('node:assert/strict');
const {calculate,eligible,check}=require('../../public/biscuit/shipment.js');
const a={id:'1',piece_weight_g:'100.000',pieces_per_box:6,pieces_per_carton:60,remaining:1000};
const b={...a,id:'2',remaining:1000};
const d='2026-12-28';
const lots={
  '1':{id:'1',remain:1000,lines:['1','2'],stocked_date:d,produced_on:d,expires_on:'2029-12-28'},
  '2':{id:'2',remain:200,lines:['1'],stocked_date:d,produced_on:d,expires_on:'2029-12-28'},
  '3':{id:'3',remain:100,lines:['2'],stocked_date:d,produced_on:d,expires_on:'2029-12-28'}
};
const row=(line,lot,unit,quantity)=>({order_item_id:line,stock_id:lot,sale_unit:unit,quantity});
assert.deepEqual(calculate(a,'箱','10'),{pieces:600n,weight:60000000n});
assert.equal(calculate(a,'斤','120.00').pieces,600n);
assert.equal(calculate(a,'盒','50').pieces,300n);
assert.equal(calculate(a,'块','100').pieces,100n);
for(const [unit,qty] of [['斤','0.1'],['块','1.1'],['箱','0'],['盒','-1'],['块','1000001'],['块','1.0001']])assert.throws(()=>calculate(a,unit,qty));
assert.throws(()=>calculate({...a,pieces_per_carton:100000},'箱','1000000'));
assert.throws(()=>calculate({...a,pieces_per_box:null},'盒','1'));
assert.equal(calculate({...a,piece_weight_g:'0.500'},'斤','0.001').pieces,1n);
assert.equal(eligible(lots['1'],'1',d),true);
assert.equal(eligible(lots['1'],'1','2026-12-27'),false);
assert.equal(eligible(lots['1'],'1','2029-12-29'),false);
assert.equal(eligible(lots['3'],'1',d),false);
assert.equal(check([],{'1':a},lots,d).ok,false);
let r=check([row('1','1','箱','10'),row('1','2','块','100')],{'1':a},lots,d);
assert(r.ok);assert.equal(r.total,700n);assert.equal(r.byLine.get('1'),700n);
r=check([row('1','1','块','800'),row('1','2','块','201')],{'1':a},lots,d);
assert(!r.ok);assert.match(r.errors[0].message,/待发货/);assert.match(r.errors[0].message,/余额/);
r=check([row('1','1','块','600'),row('2','1','块','401')],{'1':a,'2':b},lots,d);
assert(!r.ok);assert.match(r.errors[0].message,/余额/);
const first=check([row('1','1','箱','10')],{'1':a},lots,d);assert(first.ok);
const left={...a,remaining:400},after={...lots,'1':{...lots['1'],remain:400}};
const second=check([row('1','1','盒','50')],{'1':left},after,d);assert(second.ok);assert.equal(second.total,300n);
assert(!check([row('1','1','块','401')],{'1':left},after,d).ok);
const third=check([row('1','1','块','100')],{'1':{...left,remaining:100}},{...after,'1':{...after['1'],remain:100}},d);assert(third.ok);
console.log('Shipment conversions, lot eligibility, multi-line aggregation and 600+300+100 checks passed.');
