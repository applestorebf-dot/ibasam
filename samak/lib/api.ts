import { z } from 'zod';
import { seed, categories } from './catalog';
type Row = Record<string, any>;
type Env = { DB:D1Database; DEMO_MODE?:string; CINETPAY_APIKEY?:string; CINETPAY_SITE_ID?:string; CINETPAY_API_BASE?:string; WHATSAPP_NUMBER?:string };
const id=()=>crypto.randomUUID();
const now=()=>Date.now();
const str=z.string().trim().min(1).max(200);
const money=z.number().int().min(100).max(100000000);
const json=(data:unknown,status=200,headers:Record<string,string>={})=>Response.json(data,{status,headers:{'Cache-Control':'no-store','X-Content-Type-Options':'nosniff',...headers}});
function fail(message:string,status=400):never {throw Object.assign(new Error(message),{status});}
async function hash(value:string,salt:string) {const key=await crypto.subtle.importKey('raw',new TextEncoder().encode(value),'PBKDF2',false,['deriveBits']);const bits=await crypto.subtle.deriveBits({name:'PBKDF2',salt:new TextEncoder().encode(salt),iterations:100000,hash:'SHA-256'},key,256);return [...new Uint8Array(bits)].map(n=>n.toString(16).padStart(2,'0')).join('');}
const publicUser=(u:Row|null)=>u?{id:u.id,name:u.name,email:u.email,role:u.role,shop:u.shop,verified:u.verified}:null;
const txnFor=(oid:string)=>'TXN'+oid.replace(/-/g,'');
const oidFromTxn=(txn:string)=>{const h=txn.startsWith('TXN')?txn.slice(3):'';return /^[0-9a-f]{32}$/i.test(h)?`${h.slice(0,8)}-${h.slice(8,12)}-${h.slice(12,16)}-${h.slice(16,20)}-${h.slice(20)}`:null;};
const fmt=(n:number)=>new Intl.NumberFormat('fr-FR').format(n);
const waLink=(number:string,text:string)=>`https://wa.me/${number.replace(/\D/g,'')}?text=${encodeURIComponent(text)}`;
const codText=(o:Row,items:Row[],u:Row)=>`Bonjour SAMAK ! Je viens de passer la commande SMK-${o.id.slice(0,8).toUpperCase()}.\n${items.map(i=>`${i.quantity} \u00d7 ${i.title} \u2014 ${fmt(i.price*i.quantity)} F CFA`).join('\n')}\nTotal : ${fmt(o.total)} F CFA (paiement \u00e0 la livraison)\nAdresse : ${o.address}\nNom : ${u.name}\nMerci de confirmer ma commande et de convenir de la livraison.`;
export async function handleApi(req:Request,env:Env):Promise<Response> {
 const db=env.DB, url=new URL(req.url), path=url.pathname.replace(/^\/api\/?/,'');const demo=env.DEMO_MODE!=='false';
 const q=(sql:string,...params:unknown[])=>db.prepare(sql).bind(...params);
 const all=async(sql:string,...params:unknown[])=>(await q(sql,...params).all<Row>()).results;
 const one=async(sql:string,...params:unknown[])=>await q(sql,...params).first<Row>();
 const audit=(user:string,action:string,target:string)=>q('INSERT INTO audit VALUES(?,?,?,?,?)',id(),user,action,target,now());
 const pay=!!(env.CINETPAY_APIKEY&&env.CINETPAY_SITE_ID),cpBase=(env.CINETPAY_API_BASE||'https://api-checkout.cinetpay.com/v2').replace(/\/$/,'');
 const cpInit=async(oid:string,charged:number,description:string)=>{let ct:Row={};try{const res=await fetch(`${cpBase}/payment`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({apikey:env.CINETPAY_APIKEY,site_id:env.CINETPAY_SITE_ID,transaction_id:txnFor(oid),amount:charged,currency:'XOF',description,notify_url:`${url.origin}/api/payments/notify`,return_url:`${url.origin}/?payment=return&order=${oid}`,channels:'ALL'})});ct=await res.json().catch(()=>({}));}catch{fail('Le guichet de paiement est injoignable. R\u00e9essayez dans un instant.',502);}if(String(ct?.code)!=='201'||!ct?.data?.payment_url)fail(`Le guichet de paiement a refus\u00e9 la demande (${ct?.message||'erreur'}). R\u00e9essayez dans un instant.`,502);return String(ct.data.payment_url);};
 const cpCheck=async(oid:string):Promise<Row>=>{try{const res=await fetch(`${cpBase}/payment/check`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({apikey:env.CINETPAY_APIKEY,site_id:env.CINETPAY_SITE_ID,transaction_id:txnFor(oid)})});const ct:Row=await res.json().catch(()=>({}));return ct?.data??{};}catch{return {};}};
 const settle=async(o:Row,d:Row):Promise<string>=>{const st=String(d?.status||'').toUpperCase();const paid=['ACCEPTED','VALIDATED'].includes(st),gone=['REFUSED','CANCELLED','FAILED'].includes(st);if(!paid&&!gone)return o.status;const charged=Math.ceil(o.total/5)*5;if(paid&&d.amount!=null&&Number(d.amount)!==charged&&Number(d.amount)!==o.total){await audit(o.user_id,'payment_amount_mismatch',o.id).run();return o.status;}const next=paid?'paid':'failed_payment';const flip=await q('UPDATE orders SET status=? WHERE id=? AND status=?',next,o.id,'pending_payment').run();if(!flip.meta.changes)return next;const ops=[q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),o.user_id,paid?`Paiement confirm\u00e9 \u2014 commande ${o.id.slice(0,8).toUpperCase()}. Merci !`:`Paiement non abouti \u2014 commande ${o.id.slice(0,8).toUpperCase()}. Vous pouvez r\u00e9essayer.`,now()),audit(o.user_id,paid?'payment_confirmed':'payment_failed',o.id)];if(paid)ops.push(q('DELETE FROM cart WHERE user_id=?',o.user_id),q("UPDATE offers SET status='purchased' WHERE user_id=? AND status='accepted' AND product_id IN (SELECT product_id FROM order_items WHERE order_id=?)",o.user_id,o.id));else ops.push(q('UPDATE order_items SET refunded=1 WHERE order_id=? AND refunded=0',o.id));await db.batch(ops);return next;};
 if(path==='payments/notify') {
  try {
   if(req.method!=='POST')return json({ok:true});
   const form=await req.formData(),txn=String(form.get('cpm_trans_id')||''),nid=oidFromTxn(txn),o=nid?await one('SELECT * FROM orders WHERE id=?',nid):null;
   if(o&&o.status==='pending_payment'&&pay)await settle(o,await cpCheck(o.id));
  }catch(e){await audit('system','notify_error',String((e as Error).message).slice(0,120)).run().catch(()=>{});}
  return json({ok:true});
 }
 try {
  if(req.method!=='GET'&&req.method!=='POST') return json({error:'Méthode non autorisée'},405);
  if(req.method==='POST') {
   const origin=req.headers.get('origin');if(origin&&origin!==url.origin) fail('Origine non autorisée',403);
   if(!req.headers.get('content-type')?.includes('application/json')) fail('Format JSON requis',415);
   const ip=req.headers.get('cf-connecting-ip')??'local';const bucket=Math.floor(now()/60000);const rate=await q('INSERT INTO rate_limits(id,count,expires) VALUES(?,1,?) ON CONFLICT(id) DO UPDATE SET count=count+1 RETURNING count',`${ip}:${bucket}`,now()+120000).first<{count:number}>();if((rate?.count??0)>120) fail('Trop de demandes. Réessayez dans une minute.',429);
   await q('DELETE FROM rate_limits WHERE expires<?',now()).run();
  }
  const cookie=req.headers.get('cookie')?.match(/(?:^|;\s*)samak_session=([^;]+)/)?.[1];
  const user=cookie?await one('SELECT u.* FROM sessions s JOIN users u ON u.id=s.user_id WHERE s.id=? AND s.expires>?',cookie,now()):null;
  const auth=()=>{if(!user) fail('Connectez-vous pour continuer.',401);return user!;};
  const seller=()=>{const u=auth();if(!['seller','admin'].includes(u.role)) fail('Espace réservé aux vendeurs.',403);return u;};
  const admin=()=>{const u=auth();if(!['admin','moderator'].includes(u.role)) fail('Accès administration interdit.',403);return u;};
  const login=async(u:Row)=>{const token=id()+id();await q('INSERT INTO sessions VALUES(?,?,?)',token,u.id,now()+7*86400000).run();return json({user:publicUser(u)},200,{'Set-Cookie':`samak_session=${token}; HttpOnly; SameSite=Lax; Path=/; Max-Age=604800${url.protocol==='https:'?'; Secure':''}`});};
  const raw=req.method==='POST'?await req.text():'';if(raw.length>250000) fail('Contenu trop volumineux',413);
  const body=raw?JSON.parse(raw):{};
  if(path==='bootstrap'&&req.method==='GET') {
   await seed(db);
   const products=await all("SELECT p.*,u.shop,(SELECT COUNT(*) FROM bids b WHERE b.product_id=p.id) AS bid_count FROM products p JOIN users u ON u.id=p.seller_id WHERE p.status='active' ORDER BY p.created DESC");
   const shops=await all("SELECT u.id,u.name,u.shop,COUNT(p.id) AS count FROM users u JOIN products p ON p.seller_id=u.id WHERE u.role='seller' GROUP BY u.id");
   return json({products,shops,user:publicUser(user),demo,payment:demo?'demo':env.WHATSAPP_NUMBER?'delivery':pay?'online':'none',whatsapp:env.WHATSAPP_NUMBER||null,serverTime:now(),favorites:user?(await all('SELECT product_id FROM favorites WHERE user_id=?',user.id)).map(x=>x.product_id):[],cart:user?await all('SELECT product_id,quantity FROM cart WHERE user_id=?',user.id):[],notifications:user?await all('SELECT * FROM notifications WHERE user_id=? ORDER BY created DESC LIMIT 30',user.id):[]});
  }
  if(path==='auth/demo'&&req.method==='POST') {
   if(!demo) fail('Comptes de démonstration désactivés.',403);await seed(db);
   const role=z.enum(['buyer','seller','admin']).parse(body.role);
   if(role==='buyer') {if(user?.role==='buyer')return login(user);const uid=id();await q('INSERT INTO users(id,email,name,role,verified,created) VALUES(?,?,?,?,1,?)',uid,`${uid}@demo.samak.local`,'Alex Dupont','buyer',now()).run();return login((await one('SELECT * FROM users WHERE id=?',uid))!);}
   return login((await one('SELECT * FROM users WHERE id=?',role==='admin'?'demo-admin':'seller-tech'))!);
  }
  if(path==='auth/register'&&req.method==='POST') {
   const b=z.object({name:str,email:z.string().email().max(200),password:z.string().min(10).max(128),seller:z.boolean().optional(),shop:str.optional()}).parse(body);const uid=id(),salt=id();
   if(await one('SELECT id FROM users WHERE email=?',b.email.toLowerCase()))fail('Cette adresse est déjà utilisée.');
   await q('INSERT INTO users(id,email,name,password,role,shop,created) VALUES(?,?,?,?,?,?,?)',uid,b.email.toLowerCase(),b.name,`${salt}:${await hash(b.password,salt)}`,b.seller?'seller':'buyer',b.seller?(b.shop??b.name):null,now()).run();
   return login((await one('SELECT * FROM users WHERE id=?',uid))!);
  }
  if(path==='auth/login'&&req.method==='POST') {
   const b=z.object({email:z.string().email(),password:z.string().max(128)}).parse(body),u=await one('SELECT * FROM users WHERE email=?',b.email.toLowerCase());
   if(!u?.password)fail('Adresse ou mot de passe incorrect.',401);const [salt,expected]=u!.password.split(':');if(await hash(b.password,salt)!==expected)fail('Adresse ou mot de passe incorrect.',401);return login(u!);
  }
  if(path==='auth/logout'&&req.method==='POST') {if(cookie)await q('DELETE FROM sessions WHERE id=?',cookie).run();return json({ok:true},200,{'Set-Cookie':'samak_session=; HttpOnly; SameSite=Lax; Path=/; Max-Age=0'});}
  if(path==='auth/token'&&req.method==='POST') {
   if(!demo)fail('Service e-mail à configurer.',503);const b=z.object({email:z.string().email(),kind:z.enum(['verify','reset'])}).parse(body);const u=await one('SELECT id FROM users WHERE email=?',b.email.toLowerCase());let token; if(u){token=id();await q('INSERT INTO tokens VALUES(?,?,?,?)',token,u.id,b.kind,now()+900000).run();}return json({message:'Si le compte existe, un lien est préparé.',demoToken:token});
  }
  if(path==='auth/confirm'&&req.method==='POST') {const b=z.object({token:str,password:z.string().min(10).max(128).optional()}).parse(body);const t=await one('SELECT * FROM tokens WHERE id=? AND expires>?',b.token,now());if(!t)fail('Lien expiré ou invalide.');const ops=[q('DELETE FROM tokens WHERE id=?',b.token)];if(t!.kind==='verify')ops.push(q('UPDATE users SET verified=1 WHERE id=?',t!.user_id));else{if(!b.password)fail('Nouveau mot de passe requis.');const salt=id();ops.push(q('UPDATE users SET password=? WHERE id=?',`${salt}:${await hash(b.password!,salt)}`,t!.user_id),q('DELETE FROM sessions WHERE user_id=?',t!.user_id));}await db.batch(ops);return json({ok:true});}
  if(path==='favorite'&&req.method==='POST') {const u=auth(),b=z.object({productId:str,active:z.boolean()}).parse(body);await q(b.active?'INSERT OR IGNORE INTO favorites VALUES(?,?)':'DELETE FROM favorites WHERE user_id=? AND product_id=?',u.id,b.productId).run();return json({ok:true});}
  if(path==='cart'&&req.method==='POST') {
   const u=auth(),b=z.object({productId:str,quantity:z.number().int().min(0).max(20)}).parse(body),p=await one("SELECT * FROM products WHERE id=? AND status='active'",b.productId);if(!p)fail('Article introuvable.',404);if(p!.seller_id===u.id)fail('Vous ne pouvez pas acheter votre propre article.');if(p!.type==='auction')fail('Participez à l’enchère depuis la fiche article.');if(b.quantity>p!.stock)fail('Stock insuffisant.');
   await q(b.quantity?'INSERT INTO cart VALUES(?,?,?) ON CONFLICT(user_id,product_id) DO UPDATE SET quantity=excluded.quantity':'DELETE FROM cart WHERE user_id=? AND product_id=?',...b.quantity?[u.id,b.productId,b.quantity]:[u.id,b.productId]).run();return json({ok:true});
  }
  if(path==='bid'&&req.method==='POST') {
   const u=auth(),b=z.object({productId:str,maximum:money}).parse(body);const p=await one('SELECT * FROM products WHERE id=?',b.productId);if(!p)fail('Article introuvable.',404);
   const bidId=id();await db.batch([q('INSERT INTO bids VALUES(?,?,?,?,?)',bidId,b.productId,u.id,b.maximum,now()),q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),u.id,`Votre plafond privé pour « ${p!.title} » est enregistré.`,now()),q("INSERT INTO notifications SELECT ?,winner,?,0,? FROM products WHERE id=? AND winner IS NOT NULL AND winner!=?",id(),`Une nouvelle enchère a été placée sur « ${p!.title} ».`,now(),p!.id,u.id)]);return json({ok:true,product:await one('SELECT price,winner,ends FROM products WHERE id=?',b.productId)});
  }
  if(path==='offer'&&req.method==='POST') {
   const u=auth(),b=z.object({productId:str,amount:money}).parse(body),p=await one("SELECT * FROM products WHERE id=? AND status='active' AND stock>0 AND type!='auction'",b.productId);if(!p)fail('Cet article ne peut pas recevoir d’offre.');if(p!.seller_id===u.id)fail('Vous êtes le vendeur de cet article.');const oid=id();await db.batch([q('INSERT INTO offers VALUES(?,?,?,?,?,?,?,?)',oid,p!.id,u.id,b.amount,'pending',now()+48*3600000,now(),u.id),q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),p!.seller_id,`Nouvelle offre pour « ${p!.title} ».`,now())]);return json({ok:true,id:oid});
  }
  if(path==='offer/respond'&&req.method==='POST') {
   const u=auth(),b=z.object({id:str,action:z.enum(['accepted','rejected','counter']),amount:money.optional()}).parse(body),o=await one('SELECT o.*,p.seller_id FROM offers o JOIN products p ON p.id=o.product_id WHERE o.id=?',b.id);
   if(!o||![o.user_id,o.seller_id].includes(u.id))fail('Offre inaccessible.',403);if(o!.expires<now()||!['pending','counter'].includes(o!.status))fail('Cette offre n’est plus active.');if(o!.last_by===u.id)fail('Attendez la réponse de votre interlocuteur.');if(b.action==='counter'&&!b.amount)fail('Montant de contre-offre requis.');
   const result=await q('UPDATE offers SET status=?,amount=?,last_by=? WHERE id=? AND status=? AND last_by=? AND expires>?',b.action,b.action==='counter'?b.amount!:o!.amount,u.id,b.id,o!.status,o!.last_by,now()).run();if(!result.meta.changes)fail('L’offre a changé. Actualisez.',409);return json({ok:true});
  }
  if(path==='checkout'&&req.method==='POST') {
   if(!demo&&!pay)fail('Le prestataire de paiement doit \u00eatre configur\u00e9 avant tout achat r\u00e9el.',503);const u=auth(),b=z.object({key:z.string().uuid(),address:z.string().min(12).max(500),promo:z.string().max(30).optional(),auctionId:str.optional(),offerId:str.optional()}).parse(body);
   const existing=await one('SELECT * FROM orders WHERE user_id=? AND request_key=?',u.id,b.key);
   if(existing&&existing.status!=='pending_payment'){if(env.WHATSAPP_NUMBER){const eitems=await all('SELECT quantity,price,title FROM order_items WHERE order_id=?',existing.id);return json({ok:true,orderId:existing.id,whatsappUrl:waLink(env.WHATSAPP_NUMBER,codText(existing,eitems,u))});}return json({ok:true,orderId:existing.id});}
   if(existing&&!env.WHATSAPP_NUMBER){const st=await settle(existing,await cpCheck(existing.id));if(st==='paid')return json({ok:true,orderId:existing.id});if(st!=='pending_payment')fail('Ce paiement a \u00e9chou\u00e9. Relancez la commande depuis votre panier.',409);const retry=await cpInit(existing.id,Math.ceil(existing.total/5)*5,`Commande SAMAK ${existing.id.slice(0,8).toUpperCase()}`).catch(()=>null);if(retry)return json({ok:true,orderId:existing.id,paymentUrl:retry});fail('Une tentative de paiement est d\u00e9j\u00e0 en cours. Finalisez-la ou r\u00e9essayez dans quelques minutes.',409);}
   let items:Row[]=[];if(b.auctionId){const p=await one("SELECT *,1 AS quantity FROM products WHERE id=? AND winner=? AND ends<=? AND price>=reserve AND type='auction' AND stock>0",b.auctionId,u.id,now());if(!p)fail('Cette ench\u00e8re n\u2019est pas payable par votre compte.');items=[p!];}else if(b.offerId){const p=await one("SELECT p.*,1 AS quantity,o.amount AS offer_price FROM offers o JOIN products p ON p.id=o.product_id WHERE o.id=? AND o.user_id=? AND o.status='accepted' AND o.expires>?",b.offerId,u.id,now());if(!p)fail('Offre expir\u00e9e ou inaccessible.');p!.price=p!.offer_price;items=[p!];}else items=await all('SELECT p.*,c.quantity FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=?',u.id);
   if(!items.length)fail('Votre panier est vide.');if(items.some(x=>x.seller_id===u.id||x.status!=='active'))fail('Un article est indisponible.');
   if(b.promo&&b.promo.toUpperCase()!=='BIENVENUE10')fail('Code promotionnel inconnu.');
   const groups=new Map<string,number>();items.forEach(p=>groups.set(p.seller_id,Math.max(groups.get(p.seller_id)??0,p.shipping)));const subtotal=items.reduce((s,p)=>s+p.price*p.quantity,0),discount=b.promo?Math.round(subtotal*.1):0,total=subtotal-discount+[...groups.values()].reduce((a,c)=>a+c,0),oid=id();
   if(demo){
    const ops=[q('INSERT INTO orders VALUES(?,?,?,?,?,?,?,?)',oid,u.id,b.key,total,discount,b.address,'paid_demo',now())];groups.forEach((shipping,sid)=>ops.push(q('INSERT INTO shipments(id,order_id,seller_id,shipping) VALUES(?,?,?,?)',id(),oid,sid,shipping)));items.forEach(p=>ops.push(q('INSERT INTO order_items(id,order_id,product_id,seller_id,quantity,price,title) VALUES(?,?,?,?,?,?,?)',id(),oid,p.id,p.seller_id,p.quantity,p.price,p.title)));
    if(b.offerId)ops.push(q("UPDATE offers SET status='purchased' WHERE id=? AND status='accepted'",b.offerId));if(!b.offerId&&!b.auctionId)ops.push(q('DELETE FROM cart WHERE user_id=?',u.id));ops.push(q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),u.id,`Commande ${oid.slice(0,8).toUpperCase()} confirm\u00e9e en d\u00e9monstration. Aucun montant d\u00e9bit\u00e9.`,now()),q('INSERT INTO addresses VALUES(?,?,?)',id(),u.id,b.address),audit(u.id,'checkout_demo',oid));
    try{await db.batch(ops);}catch(e){const duplicate=await one('SELECT id FROM orders WHERE user_id=? AND request_key=?',u.id,b.key);if(duplicate)return json({ok:true,orderId:duplicate.id});throw e;}return json({ok:true,orderId:oid});
   }
   if(env.WHATSAPP_NUMBER){
    const ops=[q('INSERT INTO orders VALUES(?,?,?,?,?,?,?,?)',oid,u.id,b.key,total,discount,b.address,'placed',now())];groups.forEach((shipping,sid)=>ops.push(q('INSERT INTO shipments(id,order_id,seller_id,shipping) VALUES(?,?,?,?)',id(),oid,sid,shipping)));items.forEach(p=>ops.push(q('INSERT INTO order_items(id,order_id,product_id,seller_id,quantity,price,title) VALUES(?,?,?,?,?,?,?)',id(),oid,p.id,p.seller_id,p.quantity,p.price,p.title)));
    if(b.offerId)ops.push(q("UPDATE offers SET status='purchased' WHERE id=? AND status='accepted'",b.offerId));if(!b.offerId&&!b.auctionId)ops.push(q('DELETE FROM cart WHERE user_id=?',u.id));
    groups.forEach((_,sid)=>ops.push(q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),sid,`Nouvelle commande ${oid.slice(0,8).toUpperCase()} \u00e0 pr\u00e9parer (paiement \u00e0 la livraison).`,now())));
    ops.push(q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),u.id,`Commande ${oid.slice(0,8).toUpperCase()} enregistr\u00e9e. Paiement \u00e0 la livraison \u2014 confirmez via WhatsApp.`,now()),q('INSERT INTO addresses VALUES(?,?,?)',id(),u.id,b.address),audit(u.id,'checkout_cod',oid));
    try{await db.batch(ops);}catch(e){const duplicate=await one('SELECT id FROM orders WHERE user_id=? AND request_key=?',u.id,b.key);if(duplicate)return json({ok:true,orderId:duplicate.id});throw e;}
    return json({ok:true,orderId:oid,whatsappUrl:waLink(env.WHATSAPP_NUMBER!,codText({id:oid,address:b.address,total},items,u))});
   }
   const stale=await all("SELECT id FROM orders WHERE user_id=? AND status='pending_payment'",u.id);for(const s of stale){await db.batch([q("UPDATE orders SET status='cancelled' WHERE id=? AND status='pending_payment'",s.id),q('UPDATE order_items SET refunded=1 WHERE order_id=? AND refunded=0',s.id)]);}
   const charged=Math.ceil(total/5)*5,ops=[q('INSERT INTO orders VALUES(?,?,?,?,?,?,?,?)',oid,u.id,b.key,total,discount,b.address,'pending_payment',now())];groups.forEach((shipping,sid)=>ops.push(q('INSERT INTO shipments(id,order_id,seller_id,shipping) VALUES(?,?,?,?)',id(),oid,sid,shipping)));items.forEach(p=>ops.push(q('INSERT INTO order_items(id,order_id,product_id,seller_id,quantity,price,title) VALUES(?,?,?,?,?,?,?)',id(),oid,p.id,p.seller_id,p.quantity,p.price,p.title)));ops.push(q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),u.id,`Commande ${oid.slice(0,8).toUpperCase()} enregistr\u00e9e. Finalisez le paiement Mobile Money pour la confirmer.`,now()),q('INSERT INTO addresses VALUES(?,?,?)',id(),u.id,b.address),audit(u.id,'checkout_pending',oid));
   try{await db.batch(ops);}catch(e){const duplicate=await one('SELECT id FROM orders WHERE user_id=? AND request_key=?',u.id,b.key);if(duplicate)return json({ok:true,orderId:duplicate.id});throw e;}
   try{return json({ok:true,orderId:oid,paymentUrl:await cpInit(oid,charged,`Commande SAMAK ${oid.slice(0,8).toUpperCase()}`)});}catch(e){await db.batch([q("UPDATE orders SET status='cancelled' WHERE id=? AND status='pending_payment'",oid),q('UPDATE order_items SET refunded=1 WHERE order_id=? AND refunded=0',oid)]);throw e;}
  }
  if(path==='payments/status'&&req.method==='GET') {
   const u=auth(),poid=url.searchParams.get('order')??'',o=await one('SELECT * FROM orders WHERE id=? AND user_id=?',poid,u.id);
   if(!o)fail('Commande introuvable.',404);
   if(o!.status==='pending_payment'&&pay)await settle(o!,await cpCheck(o!.id));
   return json({ok:true,order:await one('SELECT id,status,total,created FROM orders WHERE id=?',o!.id)});
  }
  if(path==='order/status'&&req.method==='POST') {
   const u=auth(),b=z.object({orderId:str,action:z.enum(['confirmed','delivering','delivered','cancelled']),tracking:z.string().trim().max(120).optional()}).parse(body);
   const o=await one('SELECT * FROM orders WHERE id=?',b.orderId);
   if(!o)fail('Commande introuvable.',404);
   const staff=['admin','moderator'].includes(u.role),mine=staff?null:await one("SELECT id FROM order_items WHERE order_id=? AND seller_id=?",o!.id,u.id),owner=u.id===o!.user_id&&b.action==='cancelled'&&o!.status==='placed';if(!staff&&!mine&&!owner)fail('Commande inaccessible.',403);
   const flow:Record<string,string[]>={placed:['confirmed','cancelled'],confirmed:['delivering','cancelled'],delivering:['delivered','cancelled']};
   if(!flow[o!.status]?.includes(b.action))fail('Cette commande ne peut plus changer d\u2019\u00e9tat.',409);
   const label=String(o!.id).slice(0,8).toUpperCase(),msg:Record<string,string>={confirmed:`Commande ${label} confirm\u00e9e. Pr\u00e9paration en cours.`,delivering:`Commande ${label} en cours de livraison.`,delivered:`Commande ${label} livr\u00e9e et pay\u00e9e. Merci !`,cancelled:`Commande ${label} annul\u00e9e.`};
   const ops=[q('UPDATE orders SET status=? WHERE id=? AND status=?',b.action,o!.id,o!.status),q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),o!.user_id,msg[b.action],now()),audit(u.id,`order_${b.action}`,o!.id)];
   if(b.tracking)ops.push(q('UPDATE shipments SET tracking=? WHERE order_id=?',b.tracking,o!.id));
   if(b.action==='delivering')ops.push(q("UPDATE shipments SET status='shipped' WHERE order_id=?",o!.id));
   if(b.action==='delivered')ops.push(q("UPDATE shipments SET status='delivered' WHERE order_id=?",o!.id));
   if(b.action==='cancelled')ops.push(q('UPDATE order_items SET refunded=1 WHERE order_id=? AND refunded=0',o!.id));
   const res=await db.batch(ops);if(!res[0].meta.changes)fail('Cette commande vient d\u2019\u00eatre mise \u00e0 jour.',409);return json({ok:true});
  }
  if(path==='account'&&req.method==='GET') {
   const u=auth();return json({user:publicUser(u),whatsapp:env.WHATSAPP_NUMBER||null,orders:await all('SELECT * FROM orders WHERE user_id=? ORDER BY created DESC',u.id),items:await all('SELECT i.*,p.image FROM order_items i JOIN orders o ON o.id=i.order_id JOIN products p ON p.id=i.product_id WHERE o.user_id=?',u.id),shipments:await all('SELECT s.*,u.shop FROM shipments s JOIN orders o ON o.id=s.order_id JOIN users u ON u.id=s.seller_id WHERE o.user_id=?',u.id),bids:await all('SELECT p.id,p.title,p.image,p.price,p.ends,p.winner,p.reserve,p.stock,MAX(b.maximum) AS maximum FROM bids b JOIN products p ON p.id=b.product_id WHERE b.user_id=? GROUP BY p.id',u.id),offers:await all('SELECT o.*,p.title,p.image,p.seller_id FROM offers o JOIN products p ON p.id=o.product_id WHERE o.user_id=? OR p.seller_id=? ORDER BY o.created DESC',u.id,u.id),messages:await all('SELECT m.*,u.name AS sender_name,r.name AS recipient_name FROM messages m JOIN users u ON u.id=m.sender JOIN users r ON r.id=m.recipient WHERE m.sender=? OR m.recipient=? ORDER BY m.created',u.id,u.id),tickets:await all('SELECT * FROM tickets WHERE user_id=? ORDER BY created DESC',u.id),addresses:await all('SELECT * FROM addresses WHERE user_id=?',u.id),searches:await all('SELECT * FROM saved_searches WHERE user_id=?',u.id)});
  }
  if(path==='message'&&req.method==='POST') {const u=auth(),b=z.object({recipient:str,productId:str.optional(),body:z.string().trim().min(2).max(2000)}).parse(body);if(b.recipient===u.id)fail('Choisissez un autre destinataire.');if(!await one('SELECT id FROM users WHERE id=?',b.recipient))fail('Destinataire introuvable.');await db.batch([q('INSERT INTO messages VALUES(?,?,?,?,?,?)',id(),u.id,b.recipient,b.productId??null,b.body,now()),q('INSERT INTO notifications VALUES(?,?,?,0,?)',id(),b.recipient,`Nouveau message de ${u.name}.`,now())]);return json({ok:true});}
  if(path==='notifications/read'&&req.method==='POST') {await q('UPDATE notifications SET seen=1 WHERE user_id=?',auth().id).run();return json({ok:true});}
  if(path==='search/save'&&req.method==='POST') {const u=auth(),b=z.object({query:str}).parse(body);await q('INSERT INTO saved_searches VALUES(?,?,?,?)',id(),u.id,b.query,now()).run();return json({ok:true});}
  if(path==='ticket'&&req.method==='POST') {const u=auth(),b=z.object({orderId:str.optional(),productId:str.optional(),kind:z.enum(['return','dispute','report','contact']),body:z.string().trim().min(10).max(2000)}).parse(body);if(b.orderId&&!await one('SELECT id FROM orders WHERE id=? AND user_id=?',b.orderId,u.id))fail('Commande inaccessible.',403);await q('INSERT INTO tickets VALUES(?,?,?,?,?,?,?,?)',id(),u.id,b.orderId??null,b.productId??null,b.kind,b.body,'open',now()).run();return json({ok:true});}
  if(path==='reviews'&&req.method==='GET') {return json(await all('SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE product_id=? ORDER BY created DESC',url.searchParams.get('product')??''));}
  if(path==='review'&&req.method==='POST') {const u=auth(),b=z.object({productId:str,rating:z.number().int().min(1).max(5),body:z.string().trim().min(5).max(1000)}).parse(body);if(!await one("SELECT i.id FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.user_id=? AND i.product_id=? AND i.refunded=0",u.id,b.productId))fail('Un achat vérifié est requis.');await q('INSERT INTO reviews VALUES(?,?,?,?,?,?) ON CONFLICT(user_id,product_id) DO UPDATE SET rating=excluded.rating,body=excluded.body',id(),b.productId,u.id,b.rating,b.body,now()).run();return json({ok:true});}
  if(path==='seller'&&req.method==='GET') {const u=seller();return json({products:await all('SELECT * FROM products WHERE seller_id=? ORDER BY created DESC',u.id),orders:await all('SELECT s.id AS shipment_id,s.order_id,s.tracking,s.shipping,s.status AS shipment_status,o.status AS order_status,o.total,o.created,o.address,u.name AS buyer FROM shipments s JOIN orders o ON o.id=s.order_id JOIN users u ON u.id=o.user_id WHERE s.seller_id=? ORDER BY o.created DESC',u.id),items:await all('SELECT * FROM order_items WHERE seller_id=?',u.id),offers:await all('SELECT o.*,p.title FROM offers o JOIN products p ON p.id=o.product_id WHERE p.seller_id=? ORDER BY o.created DESC',u.id)});}
  if(path==='seller/product'&&req.method==='POST') {
   const u=seller(),b=z.object({title:str,description:z.string().trim().min(20).max(5000),category:z.enum(categories.slice(1) as [string,...string[]]),brand:str,condition:z.enum(['Neuf','Comme neuf','Très bon état','Reconditionné']),location:str,price:money,stock:z.number().int().min(1).max(999),shipping:z.number().int().min(0).max(200000),type:z.enum(['fixed','auction','offer']),image:z.string().url().max(2000).refine(s=>s.startsWith('https://')),duration:z.number().int().min(1).max(168).default(24),reserve:z.number().int().min(0).max(100000000).default(0)}).parse(body),pid=id();
   await db.batch([q('INSERT INTO products(id,seller_id,title,description,category,brand,condition,location,price,image,stock,shipping,type,ends,start_price,reserve,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',pid,u.id,b.title,b.description,b.category,b.brand,b.condition,b.location,b.price,b.image,b.type==='auction'?1:b.stock,b.shipping,b.type,b.type==='auction'?now()+b.duration*3600000:null,b.price,b.reserve,now()),audit(u.id,'publish_product',pid)]);return json({ok:true,id:pid});
  }
  if(path==='seller/product/status'&&req.method==='POST') {const u=seller(),b=z.object({id:str,status:z.enum(['active','paused'])}).parse(body);const p=await one('SELECT * FROM products WHERE id=? AND seller_id=?',b.id,u.id);if(!p)fail('Article inaccessible.',403);if(p!.type==='auction'&&await one('SELECT id FROM bids WHERE product_id=? LIMIT 1',b.id))fail('Une enchère engagée ne peut plus être retirée.');await q('UPDATE products SET status=? WHERE id=? AND seller_id=?',b.status,b.id,u.id).run();return json({ok:true});}
  if(path==='seller/shop'&&req.method==='POST') {const u=seller(),b=z.object({shop:str,name:str}).parse(body);await q('UPDATE users SET shop=?,name=? WHERE id=?',b.shop,b.name,u.id).run();return json({ok:true});}
  if(path==='seller/shipment'&&req.method==='POST') {const u=seller(),b=z.object({id:str,tracking:str}).parse(body);const result=await q("UPDATE shipments SET status='shipped_demo',tracking=? WHERE id=? AND seller_id=?",b.tracking,b.id,u.id).run();if(!result.meta.changes)fail('Expédition inaccessible.',403);return json({ok:true});}
  if(path==='admin'&&req.method==='GET') {admin();return json({users:await all('SELECT id,name,email,role,shop,created FROM users ORDER BY created DESC LIMIT 100'),products:await all('SELECT p.*,u.shop FROM products p JOIN users u ON u.id=p.seller_id ORDER BY p.created DESC'),orders:await all('SELECT * FROM orders ORDER BY created DESC LIMIT 100'),tickets:await all('SELECT t.*,u.name FROM tickets t JOIN users u ON u.id=t.user_id ORDER BY t.created DESC'),audit:await all('SELECT * FROM audit ORDER BY created DESC LIMIT 100')});}
  if(path==='admin/moderate'&&req.method==='POST') {const u=admin(),b=z.object({id:str,status:z.enum(['active','paused','removed'])}).parse(body);await db.batch([q('UPDATE products SET status=? WHERE id=?',b.status,b.id),audit(u.id,`moderate_${b.status}`,b.id)]);return json({ok:true});}
  if(path==='admin/refund'&&req.method==='POST') {const u=admin();if(u.role!=='admin')fail('Rôle administrateur requis.',403);if(!demo)fail('Prestataire de remboursement à configurer.',503);const b=z.object({orderId:str}).parse(body);if(!await one('SELECT id FROM orders WHERE id=?',b.orderId))fail('Commande introuvable.');await db.batch([q("UPDATE orders SET status='refunded_demo' WHERE id=?",b.orderId),q('UPDATE order_items SET refunded=1 WHERE order_id=? AND refunded=0',b.orderId),q("UPDATE tickets SET status='resolved' WHERE order_id=?",b.orderId),audit(u.id,'refund_demo',b.orderId)]);return json({ok:true});}
  if(path==='admin/ticket'&&req.method==='POST') {const u=admin(),b=z.object({id:str,status:z.enum(['open','resolved'])}).parse(body);await db.batch([q('UPDATE tickets SET status=? WHERE id=?',b.status,b.id),audit(u.id,'ticket_update',b.id)]);return json({ok:true});}
  if(path==='newsletter'&&req.method==='POST') {const b=z.object({email:z.string().email().max(200)}).parse(body);await q('INSERT OR IGNORE INTO newsletter VALUES(?,?)',b.email.toLowerCase(),now()).run();return json({ok:true,demo});}
  if(path==='account/delete'&&req.method==='POST') {const u=auth();if(u.role!=='buyer')fail('Contactez l’administration pour clôturer une boutique.');await db.batch([q('UPDATE users SET name=?,email=?,password=NULL WHERE id=?','Compte supprimé',`deleted-${id()}@samak.local`,u.id),q('DELETE FROM sessions WHERE user_id=?',u.id),q('DELETE FROM favorites WHERE user_id=?',u.id),q('DELETE FROM addresses WHERE user_id=?',u.id),q('DELETE FROM saved_searches WHERE user_id=?',u.id)]);return json({ok:true},200,{'Set-Cookie':'samak_session=; HttpOnly; SameSite=Lax; Path=/; Max-Age=0'});}
  return json({error:'Ressource introuvable'},404);
 } catch(e:unknown) {if(e instanceof z.ZodError)return json({error:e.issues.map(x=>`${x.path.join('.')} : ${x.message}`).join(' · ')},400);const err=e as Error & {status?:number};const safe=/Stock|Enchère/.test(err.message)?err.message.match(/(Stock[^:]*|Enchère[^:]*)(?:: SQLITE.*)?/)?.[1]:null;return json({error:err.status?err.message:safe??'Une erreur est survenue. Actualisez et réessayez.'},err.status??(safe?409:500));}
}
