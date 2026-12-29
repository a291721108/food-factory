const assert=require('node:assert/strict');
const qr=require('../../public/biscuit/qr-local.js');
const urls=[
 'https://trace.example.com/biscuit/trace/s/0123456789abcdef0123456789abcdef',
 'http://127.0.0.1:8000/biscuit/trace/s/11111111111111111111111111111111',
 'https://trace.example.com/factory/subdirectory/biscuit/trace/s/22222222222222222222222222222222',
 'https://example.com/'+ 'long-path-segment/'.repeat(8)+'biscuit/trace/s/33333333333333333333333333333333'
];
const matrices=urls.map(url=>({url,matrix:qr.matrix(url)}));
for(const {matrix} of matrices){const n=matrix.length;assert(n>=21&&n<=177&&(n-21)%4===0);assert(matrix.every(r=>r.length===n&&r.every(x=>typeof x==='boolean')));assert.equal(qr.svgPath(matrix).size,n+8);assert(matrix[0][0]);assert(matrix[6][6]);}
assert.notDeepEqual(qr.matrix(urls[0]),qr.matrix(urls[1]));
assert.throws(()=>qr.matrix('javascript:alert(1)'));
assert.throws(()=>qr.matrix('https://example.com/'+ 'x'.repeat(300)));
if(process.argv.includes('--matrices'))process.stdout.write(JSON.stringify(matrices));else console.log('Offline QR matrix, quiet zone and input tests passed.');
