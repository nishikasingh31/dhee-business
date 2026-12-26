
const $=id=>document.getElementById(id), inr=n=>'₹'+Math.round(n).toLocaleString('en-IN');

let chart;
function calc(){
 const l=+$('l').value,c=+$('c').value,d=+$('d').value,g=+$('g').value;
 $('lv').textContent=l;$('cv').textContent=c+'%';$('dv').textContent=inr(d);$('gv').textContent=g+'%';
 const swing=[1,1.09,.93,1.04,.88,1.1,.97,1.14,.91,1.06,1.18,.95]; // fixed sample ups and downs
 const leads=swing.map((s,i)=>l*(1+g/100)**i*s), rev=leads.map(x=>x*c/100*d);
 const sum=a=>a.reduce((x,y)=>x+y,0);
 $('total').textContent=inr(sum(rev));
 $('tb').innerHTML=[0,1,2,3].map(q=>{const s=leads.slice(q*3,q*3+3);return `<tr><td>Q${q+1}</td><td>${Math.round(sum(s))}</td><td>${Math.round(sum(s)*c/100)}</td><td>${inr(sum(s)*c/100*d)}</td></tr>`}).join('');
 if(!window.Chart)return;
 if(chart){chart.data.datasets[0].data=rev;chart.update()}
 else chart=new Chart($('chart'),{type:'bar',options:{maintainAspectRatio:false},data:{labels:rev.map((_,i)=>'M'+(i+1)),datasets:[{label:'Estimated revenue (₹)',data:rev,backgroundColor:['#14284b','#b8933f'],borderRadius:10}]}});
}
['l','c','d','g'].forEach(i=>$(i).oninput=calc);calc();

const ist=()=>new Date(Date.now()+19800000); // read with getUTC*
let secs=0;
function tick(){
 const t=ist(),h=t.getUTCHours(),w=t.getUTCDay();
 $('clock').textContent=t.toISOString().slice(11,19);
 $('status').textContent=(w>0&&w<6&&h>=10&&h<19)?'Within call hours':'Outside call hours';
 $('timer').textContent=secs+++' sec';
}
tick();setInterval(tick,1000);


if(window.Chart)new Chart(document.getElementById('mix'),{type:'doughnut',data:{labels:['Referrals','Search','LinkedIn','PR','Campaigns'],datasets:[{data:[30,25,20,10,15],hoverOffset:10,backgroundColor:['#14284b','#2f6b54','#7d9b8b','#c5a869','#e3d4ae']}]},options:{maintainAspectRatio:false,cutout:'62%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,padding:16}}}}});


if('IntersectionObserver'in window){const o=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');o.unobserve(e.target)}}),{threshold:0,rootMargin:'0px 0px -40px'});
document.querySelectorAll('section h2,.card-p,.tbl,.chartbox').forEach(el=>{el.classList.add('rv');o.observe(el)})}


if('IntersectionObserver'in window&&!matchMedia('(prefers-reduced-motion:reduce)').matches){const c=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;c.unobserve(e.target);const v=+e.target.dataset.v;let t0;const f=t=>{t0??=t;const k=Math.min((t-t0)/1200,1);e.target.textContent='₹'+Math.round(v*k).toLocaleString('en-IN');if(k<1)requestAnimationFrame(f)};requestAnimationFrame(f)}));document.querySelectorAll('.count').forEach(x=>c.observe(x))}
