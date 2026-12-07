(function(){
  'use strict';
  var data = window.PW_GUEST_DATA;
  if (!data || !data.id || !data.csrf) return;
  var scr=window.screen||{};
  var nav=window.navigator||{};
  var javaFlag='brak';
  try{if(typeof nav.javaEnabled==='function') javaFlag=nav.javaEnabled()?'tak':'nie';}catch(e){}
  var payload={id:data.id,csrf:data.csrf,
    screen_size:(scr.width&&scr.height)?String(scr.width)+'x'+String(scr.height):'',
    window_size:String(window.innerWidth||0)+'x'+String(window.innerHeight||0),
    colors:Number(scr.colorDepth)||0,
    cookies:typeof nav.cookieEnabled==='boolean'?(nav.cookieEnabled?'tak':'nie'):'',
    java:javaFlag,
    lang:nav.language||''};
  if (window.fetch) {
    fetch(data.url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload),keepalive:true}).catch(function(){});
  }
})();
