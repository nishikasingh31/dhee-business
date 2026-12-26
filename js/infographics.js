(()=>{
const q=id=>document.getElementById(id), inr=n=>'₹'+Math.round(n).toLocaleString('en-IN');
const after=(sec,html)=>document.querySelector(`#${sec} .container`).insertAdjacentHTML('beforeend',html);

// 1. Small gains simulator
const names=['More enquiries','Better conversion','Higher deal value'];
after('multiply',`<div class="row g-4 mt-2"><div class="col-lg-4"><div class="chartbox">${names.map((n,i)=>`<label class="w-100 mb-3">${n}: <b id="gn${i}"></b><input type="range" class="form-range" id="gr${i}" min="0" max="50" value="10"></label>`).join('')}</div></div><div class="col-lg-8"><div class="chartbox"><div class="chartwrap"><canvas id="gains" role="img" aria-label="Monthly revenue today compared with each improvement"></canvas></div></div></div></div>`);
const cards=[...document.querySelectorAll('#multiply .count')];
cards.forEach(c=>c.classList.remove('count'));
const labels=[...document.querySelectorAll('#multiply .card-p p.mb-1')];
let gc;
const gains=()=>{
 const p=[0,1,2].map(i=>+q('gr'+i).value), base=600000;
 const all=base*p.reduce((m,x)=>m*(1+x/100),1);
 p.forEach((x,i)=>{q('gn'+i).textContent='+'+x+'%';cards[i].textContent=inr(base*x/100);labels[i].textContent=x+'% '+names[i].toLowerCase()});
 cards[3].textContent=inr(all-base);
 const data=[base,...p.map(x=>base*(1+x/100)),all];
 if(!window.Chart)return;
 if(gc){gc.data.datasets[0].data=data;gc.update()}
 else gc=new Chart(q('gains'),{type:'bar',data:{labels:['Today','Enquiries','Conversion','Deal value','All three'],datasets:[{data,backgroundColor:['#9aa6bd','#14284b','#14284b','#14284b','#b8933f'],borderRadius:8}]},options:{maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>inr(c.raw)+' a month'}}},scales:{y:{beginAtZero:true}}}});
};
[0,1,2].forEach(i=>q('gr'+i).oninput=gains);gains();

// 2. Time to first signal, in weeks (same ranges as the table above it)
const levers=[['Demand campaigns',2,6,'Cost per qualified enquiry'],['Business development',4,13,'Meetings and proposals'],['PR and visibility',4,13,'Mentions and branded searches'],['Content and authority',13,26,'Inbound enquiries'],['Founder visibility',13,26,'Invitations and direct approaches']];
after('levers',`<div class="chartbox mt-4"><label class="w-100">Show what could signal within <b id="wkv"></b><input type="range" class="form-range" id="wk" min="2" max="26" value="8"></label><div class="chartwrap"><canvas id="when" role="img" aria-label="Typical weeks to first signal for each growth lever"></canvas></div><p class="mb-0 mt-3" id="wkinfo" aria-live="polite"></p></div>`);
let wc;
const when=()=>{
 const w=+q('wk').value, on=levers.filter(l=>l[1]<=w);
 q('wkv').textContent=w+' weeks';
 q('wkinfo').textContent=on.length?'Could show a signal: '+on.map(l=>l[0]).join(', ')+'.':'No lever typically signals this early.';
 const colors=levers.map(l=>l[1]<=w?'#b8933f':'#cbd5e6');
 if(!window.Chart)return;
 if(wc){wc.data.datasets[0].backgroundColor=colors;wc.update()}
 else wc=new Chart(q('when'),{type:'bar',data:{labels:levers.map(l=>l[0]),datasets:[{data:levers.map(l=>[l[1],l[2]]),backgroundColor:colors,borderRadius:8,borderSkipped:false}]},options:{indexAxis:'y',maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>`Weeks ${c.raw[0]}–${c.raw[1]}`,afterLabel:c=>'Watch: '+levers[c.dataIndex][3]}}},scales:{x:{min:0,max:26,title:{display:true,text:'Weeks'}}}}});
};
q('wk').oninput=when;when();

// 3. 90-day roadmap
const phases=[['Diagnose','Baseline report and priorities'],['Launch','Content, campaigns and outreach plan in action'],['Refine','Performance review and next-quarter plan']];
after('roadmap',`<div class="chartbox mt-4"><label class="w-100">Move through the plan: <b id="dayv"></b><input type="range" class="form-range" id="dayr" min="1" max="90" value="15"></label><div class="road">${phases.map((p,i)=>`<button type="button" data-d="${i*30+15}"><b>${p[0]}</b><span><i></i></span><small>Days ${i*30+1}–${i*30+30}</small></button>`).join('')}</div><p class="mb-0 mt-3" id="roadinfo" aria-live="polite"></p></div>`);
const steps=[...document.querySelectorAll('.road button')];
const road=()=>{
 const d=+q('dayr').value, now=Math.ceil(d/30)-1;
 q('dayv').textContent='Day '+d;
 steps.forEach((s,i)=>{s.classList.toggle('on',i===now);s.querySelector('i').style.width=Math.max(0,Math.min(1,(d-i*30)/30))*100+'%'});
 q('roadinfo').textContent=`${phases[now][0]} phase. You receive: ${phases[now][1]}.`;
};
q('dayr').oninput=road;steps.forEach(s=>s.onclick=()=>{q('dayr').value=s.dataset.d;road()});road();
})();

// 4. Symptom picker, built from the diagnosis table
(()=>{
const table=document.querySelector('#diagnose table'), rows=[...table.tBodies[0].rows].map(r=>[...r.cells].map(c=>c.textContent));
table.closest('.tbl').insertAdjacentHTML('beforebegin','<div class="chartbox mb-4"><div class="picks">'+rows.map(r=>`<button type="button" class="chip">${r[0]}</button>`).join('')+'</div><div class="path" aria-live="polite"></div></div>');
const chips=[...document.querySelectorAll('.picks .chip')];
const pick=i=>{chips.forEach((c,j)=>{c.classList.toggle('on',i===j);c.setAttribute('aria-pressed',i===j)});
 document.querySelector('.path').innerHTML=['Likely gap','First move','Measure to watch'].map((h,k)=>`<div><small>${h}</small><b>${rows[i][k+1]}</b></div>`).join('<span aria-hidden="true">→</span>')};
chips.forEach((c,i)=>c.onclick=()=>pick(i));pick(0);

// 5. Enquiry source explorer, driving the doughnut
const chart=window.Chart&&Chart.getChart(document.getElementById('mix'));
if(!chart)return;
chart.canvas.closest('.chartbox').insertAdjacentHTML('beforeend','<label class="w-100 mt-3">Monthly enquiries: <b id="mev"></b><input type="range" class="form-range" id="me" min="50" max="1000" step="10" value="240"></label><p class="mb-0" id="meinfo" aria-live="polite"></p>');
const input=document.getElementById('me');let sel=0;
const show=()=>{const n=+input.value,d=chart.data;document.getElementById('mev').textContent=n;
 document.getElementById('meinfo').textContent=`${d.labels[sel]}: about ${Math.round(n*d.datasets[0].data[sel]/100)} enquiries (${d.datasets[0].data[sel]}%). Select a slice to compare.`};
chart.options.onClick=(e,els)=>{if(els.length){sel=els[0].index;show()}};chart.update();
input.oninput=show;show();
})();

// Hero calculator: each slider is also its bar
(()=>{
const g=id=>document.getElementById(id);
const run=ev=>{
 // customers can never exceed qualified leads
 if(+g('hc').value>+g('hq').value){if(ev&&ev.target.id==='hq')g('hc').value=g('hq').value;else g('hq').value=g('hc').value}
 const e=+g('he').value,q=+g('hq').value,c=+g('hc').value;
 g('hqv').textContent='('+q+'%)';g('hcv').textContent='('+c+'%)';
 g('hen').textContent=e;g('hqn').textContent=Math.round(e*q/100);g('hcn').textContent=Math.round(e*c/100);
 ['he','hq','hc'].forEach(i=>{const x=g(i);x.style.setProperty('--fill',(x.value-x.min)/(x.max-x.min)*100+'%')});
 g('hnote').textContent=c<=98&&c+2<=q?`Raising customers from ${c}% to ${c+2}% of enquiries adds about ${Math.round(e*.02)} a month.`:'';
};
['he','hq','hc'].forEach(i=>g(i).oninput=run);run();
})();
