/* SLK Independent – site scripts */
(function(){
'use strict';
var $=function(s,r){return(r||document).querySelector(s)},$$=function(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s))};
var R=function(n){return 'R'+Number(n).toLocaleString('en-ZA')};
/* Keep in sync with PRODUCTS in forms/config.php (the server re-checks every price). */
var PRODUCTS=[
{id:'sweater',name:'Sweater',price:350,sizes:1},{id:'hoodie',name:'Hoodie',price:400,sizes:1},
{id:'golfer',name:'Golfer t-shirt',price:300,sizes:1},{id:'roundneck',name:'Round-neck t-shirt',price:220,sizes:1},
{id:'tracksuit',name:'Tracksuit',price:900,sizes:1},{id:'overalls',name:'Overalls',price:1000,sizes:1},
{id:'apron',name:'Apron',price:150,sizes:0},{id:'dress',name:'Dress (from)',price:650,sizes:1},
{id:'bucket',name:'Bucket hat',price:150,sizes:0},{id:'cap',name:'Cap',price:150,sizes:0},{id:'beanie',name:'Beanie',price:150,sizes:0}];
var SHIPPING=60,KEY='slkCart';
function load(){try{return JSON.parse(localStorage.getItem(KEY))||[]}catch(e){return[]}}
function save(c){try{localStorage.setItem(KEY,JSON.stringify(c))}catch(e){}count()}
function count(){var n=load().reduce(function(t,i){return t+i.qty},0);$$('.cart-count').forEach(function(e){e.textContent=n})}
function prod(id){return PRODUCTS.filter(function(p){return p.id===id})[0]}
function subtotal(c){return c.reduce(function(t,i){var p=prod(i.id);return t+(p?p.price*i.qty:0)},0)}

/* nav */
var burger=$('.burger'),nav=$('.nav');
if(burger){burger.addEventListener('click',function(){var o=nav.classList.toggle('open');burger.setAttribute('aria-expanded',o)})}
$$('.year').forEach(function(e){e.textContent=new Date().getFullYear()});
count();

/* form error banner (?error=...) */
var q=new URLSearchParams(location.search),msg=$('.msg');
if(msg&&q.get('error')){msg.textContent=({invalid:'Please check the highlighted details and try again.',wait:'Please wait a few seconds before sending again.',mail:'We could not send your message. Please try again or call us.',empty:'Your cart is empty.'})[q.get('error')]||'Something went wrong. Please try again.';msg.classList.add('show')}
$$('form[data-validate]').forEach(function(f){f.addEventListener('submit',function(e){
  var bad=$$('[required]',f).filter(function(i){return i.type==='checkbox'?!i.checked:!i.value.trim()});
  var em=$('[type=email]',f);if(em&&em.value&&!/^\S+@\S+\.\S+$/.test(em.value))bad.push(em);
  if(bad.length){e.preventDefault();bad[0].focus();if(msg){msg.textContent='Please complete the required fields.';msg.classList.add('show')}}})});

/* thank-you page */
var ty=$('#ty');if(ty){var t=q.get('t'),ref=q.get('ref');
  var m={contact:'Your message has been sent. We will reply soon.',join:'Welcome to the movement. We will contact you on WhatsApp.',paid:'Your payment is being confirmed.',order:'Your order is received. We will contact you about collection or delivery.'};
  $('#ty-msg').textContent=m[t]||'Thank you.';if(ref)$('#ty-ref').textContent='Reference: '+ref;
  if(t==='paid'||t==='order')save([])}

/* shop */
var grid=$('#pgrid');
if(grid){PRODUCTS.forEach(function(p){
  var d=document.createElement('div');d.className='prod';
  d.innerHTML='<img src="images/products/'+p.id+'.jpg" alt="'+p.name+' with SLK Independent print" loading="lazy" width="400" height="400"><div class="in"><h3>'+p.name+'</h3><div class="price">'+R(p.price)+'</div>'+
  (p.sizes?'<label>Size <select>'+['S','M','L','XL','2XL','3XL'].map(function(s){return'<option'+(s==='L'?' selected':'')+'>'+s+'</option>'}).join('')+'</select></label>':'<div class="note">One size</div>')+
  '<button class="btn" type="button">Add to cart</button></div>';
  $('button',d).addEventListener('click',function(){var s=p.sizes?$('select',d).value:'One size',c=load(),k=c.filter(function(i){return i.id===p.id&&i.size===s})[0];
    k?k.qty++:c.push({id:p.id,size:s,qty:1});save(c);var b=$('button',d);b.textContent='Added';setTimeout(function(){b.textContent='Add to cart'},1000)});
  grid.appendChild(d)})}

/* checkout */
var sum=$('#summary');
if(sum){var c=load(),fee=0;
  function draw(){c=load();
    if(!c.length){sum.innerHTML='<p>Your cart is empty. <a href="shop.html">Go to the shop</a>.</p>';$('#cartjson').value='[]';return}
    var h=c.map(function(i,k){var p=prod(i.id);return'<div class="line"><span>'+p.name+' ('+i.size+')</span><span class="qty"><button type="button" data-k="'+k+'" data-d="-1" aria-label="Less">−</button>'+i.qty+'<button type="button" data-k="'+k+'" data-d="1" aria-label="More">+</button></span><span>'+R(p.price*i.qty)+'</span></div>'}).join('');
    var del=$('#delivery')&&$('#delivery').value==='del';fee=del?SHIPPING:0;
    h+='<div class="line"><span>Delivery</span><span>'+(del?R(fee):'Free collection')+'</span></div><div class="line tot"><span>Total</span><span>'+R(subtotal(c)+fee)+'</span></div>';
    sum.innerHTML=h;$('#cartjson').value=JSON.stringify(c)}
  sum.addEventListener('click',function(e){var b=e.target.closest('button[data-k]');if(!b)return;var cc=load(),i=cc[+b.dataset.k];i.qty+=+b.dataset.d;if(i.qty<1)cc.splice(+b.dataset.k,1);save(cc);draw()});
  var dl=$('#delivery');if(dl)dl.addEventListener('change',draw);draw()}

/* donate */
var am=$('#amounts');
if(am){[50,100,250,500,1000].forEach(function(a,i){var b=document.createElement('button');b.type='button';b.textContent=R(a);b.setAttribute('aria-pressed',i===1);
  b.addEventListener('click',function(){$('#amount').value=a;$$('button',am).forEach(function(x){x.setAttribute('aria-pressed',x===b)})});am.appendChild(b)});
  $('#amount').addEventListener('input',function(){$$('button',am).forEach(function(x){x.setAttribute('aria-pressed',false)})})}
})();
