(()=>{
const $=id=>document.getElementById(id);
const pad=n=>String(n).padStart(2,'0');
const t12=t=>{const[h,m]=t.split(':');return `${h%12||12}:${m} ${h<12?'AM':'PM'}`};
const nice=d=>new Date(d+'T00:00:00').toLocaleDateString('en-IN',{weekday:'short',day:'numeric',month:'short',year:'numeric'});
let days={},office='',month,day,slot;

const el=(tag,cls,text)=>{const e=document.createElement(tag);e.className=cls;e.textContent=text??'';return e};
const hasFree=d=>(days[d]||[]).some(s=>s.free);

function calendar(){
 const y=month.getFullYear(),m=month.getMonth(),grid=$('cal');
 $('month').textContent=month.toLocaleDateString('en-IN',{month:'long',year:'numeric'});
 grid.replaceChildren(...['Mo','Tu','We','Th','Fr','Sa','Su'].map(x=>el('span','dow',x)));
 for(let i=(month.getDay()+6)%7;i>0;i--)grid.append(el('span',''));
 for(let n=1;n<=new Date(y,m+1,0).getDate();n++){
  const key=`${y}-${pad(m+1)}-${pad(n)}`,b=el('button','calday'+(key===day?' on':''),n);
  b.type='button';b.disabled=!hasFree(key);
  b.setAttribute('aria-label',nice(key)+(b.disabled?', no free slots':''));
  b.setAttribute('aria-pressed',key===day);
  b.onclick=()=>{day=key;slot=null;calendar();times()};
  grid.append(b);
 }
}
function times(){
 $('slots').replaceChildren(...(days[day]||[]).map(s=>{
  const b=el('button','timeslot'+(slot===s.id?' on':''),t12(s.time));
  b.type='button';b.disabled=!s.free;b.setAttribute('aria-pressed',slot===s.id);
  b.onclick=()=>{slot=s.id;times()};
  return b;
 }));
 const s=(days[day]||[]).find(x=>x.id===slot);
 $('picked').textContent=s?`${nice(day)} at ${t12(s.time)} IST`:day?`${nice(day)}: choose a time.`:'Choose a date.';
}
async function load(){
 try{
  const r=await fetch('api/slots.php',{cache:'no-store'}),j=await r.json();
  if(!r.ok)throw 0;
  days=j.days;office=j.office;
  if(!hasFree(day)){day=Object.keys(days).find(hasFree)||null;slot=null}
  if(!(days[day]||[]).some(s=>s.id===slot&&s.free))slot=null;
  const first=day?new Date(day+'T00:00:00'):new Date();
  month??=new Date(first.getFullYear(),first.getMonth(),1);
  calendar();times();mode();
  if(!day)$('picked').textContent='No free slots right now. Email contactus@dheebusiness.com.';
 }catch{$('picked').textContent='Slots could not be loaded. Email contactus@dheebusiness.com.'}
}
function mode(){
 const v=document.querySelector('[name=mode]:checked').value;
 $('modeinfo').textContent=v==='online'?'We send the meeting link when we confirm.':(office||'We share the office address when we confirm.');
}
function say(text,type){const a=$('bookmsg');a.textContent=text;a.className='alert alert-'+type}

$('prev').onclick=()=>{month.setMonth(month.getMonth()-1);calendar()};
$('next').onclick=()=>{month.setMonth(month.getMonth()+1);calendar()};
document.querySelectorAll('[name=mode]').forEach(r=>r.onchange=mode);
$('bookform').onsubmit=async e=>{
 e.preventDefault();
 if(!slot)return say('Choose a date and time first.','warning');
 const f=e.target,data=Object.fromEntries(new FormData(f)),btn=f.querySelector('[type=submit]'),when=$('picked').textContent;
 data.slot_id=slot;btn.disabled=true;
 try{
  const r=await fetch('api/book.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}),j=await r.json();
  if(r.ok){f.reset();slot=null;say(`Request sent for ${when}. The time is held for you, and we will contact you to confirm.`,'success')}
  else say(j.error,'danger');
  await load();
 }catch{say('Could not reach the server. Please try again.','danger')}
 btn.disabled=false;
};
load();
})();
