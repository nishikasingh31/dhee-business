(()=>{
const q=id=>document.getElementById(id);
const stages=[['Business goal','Agree the revenue target and timeline.','Target revenue'],['Opportunity','Find where the revenue can come from.','Size of each segment'],['Visibility','Reach the right people.','Qualified reach'],['Trust','Show proof and expertise.','Branded searches'],['Demand','Turn interest into enquiries.','Qualified enquiries'],['Conversion','Turn enquiries into customers.','Conversion rate'],['Revenue','Grow deal value and closed sales.','Monthly revenue'],['Expansion','Repeat what works in new markets.','Revenue from new segments']];
const icons=['<path d="M12 3 3 8l9 5 9-5zM3 12l9 5 9-5M3 16l9 5 9-5"/>','<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>','<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>','<path d="M12 3 5 6v5c0 5 3 8 7 10 4-2 7-5 7-10V6z"/>','<path d="m3 17 6-6 4 4 8-8M15 7h6v6"/>','<path d="m5 12 5 5 9-10"/>','<path d="M12 3v18M16 7c-1-1.3-2.4-2-4-2-2.2 0-4 1.3-4 3.3C8 13 16 11 16 15.7c0 2-1.8 3.3-4 3.3-1.6 0-3.2-.7-4-2"/>','<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'];
q('flow').innerHTML=stages.map((x,i)=>`<button type="button"><b>0${i+1}</b><i><svg viewBox="0 0 24 24" aria-hidden="true">${icons[i]}</svg></i>${x[0]}</button>`).join('');
const btn=[...q('flow').children];
const pick=i=>{btn.forEach((b,j)=>{b.classList.toggle('on',i===j);b.setAttribute('aria-pressed',i===j)});q('flowinfo').innerHTML=`<strong>${stages[i][0]}.</strong> ${stages[i][1]}<br><small>Measure: ${stages[i][2]}</small>`};
btn.forEach((b,i)=>b.onclick=()=>pick(i));pick(0);

const rates=[['Reached to interested',12,40],['Interested to enquiry',20,60],['Enquiry to qualified',40,90],['Qualified to customer',25,70]],names=['Reached','Interested','Enquiries','Qualified','Customers'];
q('rates').innerHTML=rates.map((r,i)=>`<label class="w-100 mb-3">${r[0]}: <b id="rv${i}"></b><input type="range" class="form-range" id="r${i}" min="1" max="${r[2]}" value="${r[1]}"></label>`).join('');
q('funnel').innerHTML=names.map(()=>'<div class="fbar"></div>').join('');
const draw=()=>{let v=10000;[...q('funnel').children].forEach((el,i)=>{if(i){const p=+q('r'+(i-1)).value;q('rv'+(i-1)).textContent=p+'%';v*=p/100}el.style.width=(100-i*15)+'%';el.textContent=`${names[i]}: ${Math.round(v).toLocaleString('en-IN')}`})};
rates.forEach((_,i)=>q('r'+i).oninput=draw);draw();

document.querySelectorAll('#kind .chip').forEach(c=>c.onclick=()=>{
 const ch=window.Chart&&Chart.getChart(q('chart'));if(!ch)return;
 ch.config.type=c.dataset.t;Object.assign(ch.data.datasets[0],{borderColor:'#b8933f',tension:.35});ch.update();
 document.querySelectorAll('#kind .chip').forEach(x=>x.classList.toggle('on',x===c));
});
})();
