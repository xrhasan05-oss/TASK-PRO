const body=document.body;
if(localStorage.taskTheme==='dark')body.classList.add('dark');
document.querySelectorAll('.theme-toggle').forEach(b=>b.addEventListener('click',()=>{body.classList.toggle('dark');localStorage.taskTheme=body.classList.contains('dark')?'dark':'light'}));
const sidebar=document.getElementById('sidebar');
const menuToggle=document.getElementById('menuToggle');
const navBackdrop=document.getElementById('navBackdrop');
function setNavigationOpen(open){
 if(!sidebar||!menuToggle)return;
 sidebar.classList.toggle('open',open);
 document.body.classList.toggle('nav-open',open);
 menuToggle.setAttribute('aria-expanded',String(open));
 menuToggle.setAttribute('aria-label',open?'Close navigation':'Open navigation');
}
menuToggle?.addEventListener('click',()=>setNavigationOpen(!sidebar?.classList.contains('open')));
navBackdrop?.addEventListener('click',()=>setNavigationOpen(false));
sidebar?.querySelectorAll('nav a').forEach(link=>link.addEventListener('click',()=>setNavigationOpen(false)));
document.addEventListener('keydown',event=>{if(event.key==='Escape')setNavigationOpen(false)});
function showToast(message,error=false){const el=document.getElementById('toast');if(!el)return;el.textContent=message;el.className='toast show'+(error?' error':'');setTimeout(()=>el.className='toast',3200)}
const announcementModal=document.getElementById('announcementModal');
if(announcementModal){
 const announcementId=announcementModal.dataset.announcementId;
 const storageKey=`taskMaisonAnnouncement:${announcementId}`;
 if(!localStorage.getItem(storageKey))announcementModal.hidden=false;
 announcementModal.querySelectorAll('[data-dismiss-announcement]').forEach(button=>button.addEventListener('click',()=>{
  localStorage.setItem(storageKey,'dismissed');
  announcementModal.hidden=true;
 }));
}
document.querySelectorAll('.ad-complete').forEach((button,index)=>{
 let seconds=10;
 const timer=setInterval(()=>{seconds--;button.textContent=seconds>0?`Wait ${seconds}s`:'Complete Ad';if(seconds<=0){clearInterval(timer);button.disabled=false;}},1000);
});
document.addEventListener('click',async event=>{
 const button=event.target.closest('.copy-code');
 if(!button)return;
 const value=button.dataset.copy||'';
 if(!value){showToast('No redeem code to copy.',true);return;}
 try{
  if(navigator.clipboard&&window.isSecureContext){
   await navigator.clipboard.writeText(value);
  }else{
   const input=document.createElement('textarea');
   input.value=value;
   input.setAttribute('readonly','');
   input.style.position='fixed';
   input.style.opacity='0';
   document.body.append(input);
   input.select();
   const copied=document.execCommand('copy');
   input.remove();
   if(!copied)throw new Error('Clipboard copy was denied.');
  }
  const original=button.textContent;
  button.textContent='Copied!';
  showToast('Redeem code copied.');
  setTimeout(()=>{if(button.isConnected)button.textContent=original;},1800);
 }catch(error){
  showToast('Could not copy. Please select and copy the code manually.',true);
 }
});
