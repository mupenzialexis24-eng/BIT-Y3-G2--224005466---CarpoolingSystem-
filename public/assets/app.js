'use strict';
const menuToggle=document.getElementById('menuToggle');
if(menuToggle){menuToggle.addEventListener('click',()=>document.getElementById('mainNav').classList.toggle('open'));}
// Day 3: DOM events and dynamic element creation. Day 9: Fetch, async/await and debounce.
const search=document.getElementById('tripSearch');
if(search&&window.CARPOOL_API){let timer=null,controller=null;const results=document.getElementById('tripResults'),status=document.getElementById('searchStatus'),empty=document.getElementById('emptyTrips');
 const escapeHTML=value=>String(value??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
 function card(t){
  const date=new Date(String(t.departure_time).replace(' ','T'));
  const bookBase=window.CARPOOL_BOOK_URL||'index.php?route=booking-form';
  const bookHref=bookBase+(bookBase.includes('?')?'&':'?')+'trip_id='+encodeURIComponent(t.trip_id);
  const action=window.CARPOOL_IS_AUTHENTICATED
    ? `<a class="btn small primary" href="${bookHref}">Book this ride</a>`
    : `<a class="btn small primary" href="${window.CARPOOL_LOGIN_URL}">Log in to book</a>`;
  return `<article class="trip-card"><div class="trip-top"><span class="pill">${escapeHTML(t.status)}</span><span class="muted">${escapeHTML(date.toLocaleString())}</span></div><div class="route-line"><div><small>FROM</small><b>${escapeHTML(t.origin)}</b></div><span>→</span><div><small>TO</small><b>${escapeHTML(t.destination)}</b></div></div><div class="trip-bottom"><span>${escapeHTML(t.driver_name)} · ${Number(t.seats_available)} seats</span><b>${Number(t.fare).toLocaleString()} RWF</b></div><div class="card-actions">${action}</div></article>`;
}
 async function run(){if(controller)controller.abort();controller=new AbortController();status.textContent='Searching…';try{const response=await fetch(`${window.CARPOOL_API}&q=${encodeURIComponent(search.value)}`,{headers:{Accept:'application/json'},signal:controller.signal});const body=await response.json();if(!response.ok)throw new Error(body.message||'Search failed');results.innerHTML=body.data.map(card).join('');empty.hidden=body.data.length!==0;status.textContent=`${body.meta.count} ride(s) found`;}catch(error){if(error.name!=='AbortError')status.textContent='Could not load trips. Please try again.';}}
 search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(run,300);});
}
// Client-side convenience validation. PHP repeats all important checks on the server.
document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',event=>{if(!form.checkValidity()){event.preventDefault();form.reportValidity();}}));
