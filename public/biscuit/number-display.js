(function(root){
  'use strict';
  // Read-only rounding and lossless normalization of editable values.
  function parts(v){return /^(-?)(\d+)(?:\.(\d+))?$/.exec(String(v??''));}
  function cents(n,negative=false){return (negative&&n!==0n?'-':'')+(n/100n)+'.'+String(n%100n).padStart(2,'0');}
  function decimal(v,missing='—'){
    const m=parts(v);if(!m)return missing;
    const d=(m[3]||'').padEnd(3,'0');
    return cents(BigInt(m[2])*100n+BigInt(d.slice(0,2))+(d[2]>='5'?1n:0n),m[1]==='-');
  }
  function scaled(v,scale=3){
    const n=BigInt(v),a=n<0n?-n:n,d=10n**BigInt(scale);
    return cents((a*100n+d/2n)/d,n<0n);
  }
  function jin(milliGrams){
    const n=BigInt(milliGrams),a=n<0n?-n:n;
    return cents((a+2500n)/5000n,n<0n);
  }
  function quantity(v,unit,missing='—'){
    const m=parts(v);if(!m)return missing;
    if(['pcs','个','块','盒','箱','袋','件'].includes(unit)&&!/[1-9]/.test(m[3]||''))return String(BigInt(m[1]+m[2]));
    return decimal(v,missing);
  }
  function input(v){const m=parts(v);if(!m)return String(v??'');return (m[3]||'').replace(/0+$/,'').length<=2?decimal(v):String(v);}
  const api={decimal,scaled,jin,quantity,input};
  if(typeof module!=='undefined'&&module.exports)module.exports=api;
  else root.BiscuitNumber=api;
})(typeof globalThis!=='undefined'?globalThis:this);
