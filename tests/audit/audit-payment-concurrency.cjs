const {spawn,execFileSync}=require('child_process');
const {randomUUID}=require('crypto');
const script='tests/audit/audit-payment-concurrency.php';
const run=(args)=>new Promise((resolve,reject)=>{let out='';const p=spawn('php',[script,...args]);p.stdout.on('data',d=>out+=d);p.stderr.on('data',d=>out+=d);p.on('exit',c=>c?reject(new Error(out)):resolve(out));});
(async()=>{
const data=JSON.parse(execFileSync('php',[script,'setup'],{encoding:'utf8'}));
const key=randomUUID();
const over=await Promise.all([run(['pay',data.user,data.invoices[0],randomUUID(),'60']),run(['pay',data.user,data.invoices[0],randomUUID(),'60'])].map(p=>p));
const replay=await Promise.all([run(['pay',data.user,data.invoices[1],key,'20']),run(['pay',data.user,data.invoices[1],key,'20'])]);
const rows=JSON.parse(execFileSync('php',[script,'verify',...data.invoices.map(String)],{encoding:'utf8'}));
const pass=rows[0].count===1&&rows[0].total===60&&rows[1].count===1&&rows[1].total===20;
console.log(JSON.stringify({over,replay,rows,pass})); if(!pass)process.exitCode=1;
})().catch(e=>{console.error(e.message);process.exitCode=1;});
