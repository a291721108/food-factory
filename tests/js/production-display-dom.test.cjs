const {chromium}=require('playwright');
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const root=path.resolve(__dirname,'../..');
const template=fs.readFileSync(path.join(root,'resources/views/biscuit/production/form.blade.php'),'utf8').match(/<template id="prod-evidence-template">[\s\S]*?<\/template>/)[0];
const material=[{id:1,type:1,name:'面粉',code:'F'},{id:2,type:1,name:'白糖',code:'S'},{id:3,type:2,name:'包装袋',code:'P'}];
const lot=(id,material_id,remain_qty,type=1,base_unit='g')=>({id,lot_no:'LOT'+id,material_id,remain_qty,type,base_unit,stocked_date:'2026-12-01',produced_on:'2026-12-01',expires_on:'2027-12-01'});
const config={today:'2026-12-28',materials:material,products:[{id:1,recipe_code:'R1',piece_weight_g:'100.000',pieces_per_box:6,pieces_per_carton:60,shelf_life_months:36}],lots:[lot(1,1,'999999.999'),lot(2,2,'50000.000'),lot(3,3,'1000.000',4,'pcs')],old:{first:[{material_id:1,qty:'110',unit:'斤',allocations:[{stock_id:1,qty:'55000.000'}]},{material_id:2,qty:'10',unit:'斤',allocations:[{stock_id:2,qty:'5000.000'}]}],second:[{material_id:2,qty:'10',unit:'斤',allocations:[{stock_id:2,qty:'5000.000'}]}],crush:[{qty:'54',unit:'千克'}],pack:[{material_id:3,qty:'600',unit:'个',allocations:[{stock_id:3,qty:'600.000'}]}]}};
const fields={started_on:'2026-12-28',compressed_on:'2026-12-28',packed_on:'2026-12-28',produced_on:'2026-12-28',stocked_on:'2026-12-28',carton_count:'10',loose_boxes:'0',loose_pieces:'0',packed_pieces:'600',good_pieces:'600',reweighed_qty:'54',reweighed_unit:'千克',loss_qty:'1',loss_unit:'千克',expires_on:'',expiry_mode:'auto',quality_note:'真实测试'};
const html='<form id="production-form">'+Object.entries(fields).map(([k,v])=>'<input name="'+k+'" value="'+v+'">').join('')+'<select name="product_id"><option value="1">商品</option></select><select name="sugar_material_id"><option value="2">糖</option></select><input type="checkbox" name="quality_release" value="1"><div id="prod-spec"></div><div id="prod-pack-total"></div><div id="prod-expiry-summary"></div><button id="prod-reset-expiry" type="button">恢复</button><button id="use-pack-total" type="button">合计</button><div id="prod-summary"></div>'+['first','crush','second','pack'].map(k=>'<div id="rows-'+k+'"></div>').join('')+'<button id="prod-submit" type="submit">提交</button></form>'+template+'<script type="application/json" id="prod-config">'+JSON.stringify(config)+'</script>';
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 try{
 const page=await browser.newPage(),errors=[];page.on('pageerror',err=>errors.push(err.message));
 await page.setContent(html);
 await page.addScriptTag({path:path.join(root,'public/biscuit/number-display.js')});
 await page.addScriptTag({path:path.join(root,'public/biscuit/production.js')});
 const summary=await page.locator('#prod-summary').textContent();
 assert.match(summary,/外部食品原料合计：130\.00 斤/);
 assert.match(summary,/面粉：110\.00 斤（初次 110\.00 斤，追加 0\.00 斤）/);
 assert.match(summary,/白糖：20\.00 斤（初次 10\.00 斤，追加 10\.00 斤）/);
 assert.match(summary,/包装袋：600 个/);
 assert.match(await page.locator('#prod-spec').textContent(),/100\.00 g\/块/);
 assert.equal(await page.locator('[name="expires_on"]').inputValue(),'2029-12-28');
 const first=page.locator('#rows-first .prod-row').first();
 assert.equal(await first.locator('[data-alloc-qty]').inputValue(),'55000.00');
 assert.match(await first.locator('[data-allocated]').textContent(),/55000\.00 \/ 已分配 55000\.00 g · 一致/);
 await first.locator('[data-unit]').selectOption('克');
 await first.locator('[data-qty]').fill('0.001');
 await first.getByRole('button',{name:'推荐有效批次及数量'}).click();
 assert.equal(await first.locator('[data-alloc-qty]').inputValue(),'0.001');
 assert.match(await first.locator('[data-allocated]').textContent(),/一致/);
 assert.deepEqual(errors,[]);
 console.log('Production DOM: 130.00斤总量, 110.00斤面粉, 20.00斤糖, 600个包材, 自动保质期及0.001精确分配 all passed');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
