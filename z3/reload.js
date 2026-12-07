(() => {
 const target=document.getElementById('z3GuestContent');if(!target)return;
 let busy=false;
 async function refresh(){
  if(busy||document.hidden)return;busy=true;
  const link=new URL(location.href);link.searchParams.set('partial','1');
  try{const r=await fetch(link,{credentials:'same-origin',cache:'no-store'});
   if(!r.ok)throw Error('HTTP '+r.status);
   target.innerHTML=await r.text();
   const stamp=target.querySelector('#z3LastUpdated');
   if(stamp)stamp.textContent='Odświeżono: '+new Date().toLocaleTimeString('pl-PL')+' · co 15 s';
  }catch(e){const stamp=target.querySelector('#z3LastUpdated');if(stamp)stamp.textContent='Nie można odświeżyć: '+e.message;}
  finally{busy=false;}
 }
 target.addEventListener('click',event=>{
  const link=event.target.closest('a');if(!link)return;
  const url=new URL(link.href,location.href);
  if(url.origin!==location.origin||url.pathname!==location.pathname)return;
  event.preventDefault();history.replaceState(null,'',url);refresh();
 });
 setInterval(refresh,15000);
})();
