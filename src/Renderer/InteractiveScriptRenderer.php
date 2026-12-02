<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

/**
 * The site script: mobile menu, header shadow, carousels and slideshows (arrows, dots, autoplay
 * with pause, keyboard, swipe), metrics that count up when they scroll into view, the cart count
 * and search boxes that filter the cards below them as the visitor types.
 * Everything respects prefers-reduced-motion and leaves the page usable without script.
 */
final class InteractiveScriptRenderer
{
    public function render(): string
    {
        return <<<'JS'
(()=>{
const reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
const ready=el=>{if(el.dataset.pcReady==='1')return false;el.dataset.pcReady='1';return true};
function menus(){
 document.querySelectorAll('[data-pc-menu-toggle]').forEach(button=>{
  if(!ready(button))return;
  button.addEventListener('click',()=>{const header=button.closest('.pc-header');if(!header)return;const open=!header.classList.contains('is-open');header.classList.toggle('is-open',open);button.setAttribute('aria-expanded',open?'true':'false')});
 });
 const header=document.querySelector('.pc-header');
 if(header&&ready(header)){const shade=()=>header.classList.toggle('is-scrolled',scrollY>8);addEventListener('scroll',shade,{passive:true});shade()}
}
function slider(root){
 if(!ready(root))return;
 const track=root.querySelector('[data-pc-track]');const items=track?[...track.children].filter(el=>el.classList.contains('pc-card')):[];
 if(!track||!items.length)return;
 const carousel=root.dataset.pcInteractive==='carousel';
 const previous=root.querySelector('[data-pc-previous]'),next=root.querySelector('[data-pc-next]'),dots=root.querySelector('[data-pc-dots]'),pause=root.querySelector('[data-pc-pause]');
 const interval=Math.max(2000,Number(root.dataset.pcInterval)||5000);
 let autoplay=root.dataset.pcAutoplay==='true'&&!reduce&&items.length>1,current=0,timer=0,held=false,buttons=[];
 if(pause&&!autoplay)pause.hidden=true;
 items.forEach((item,index)=>{item.setAttribute('role','group');item.setAttribute('aria-roledescription','slide');item.setAttribute('aria-label',`${index+1} of ${items.length}`)});
 const step=()=>{const gap=parseFloat(getComputedStyle(track).columnGap||getComputedStyle(track).gap)||0;return items[0].getBoundingClientRect().width+gap};
 const count=()=>carousel?Math.max(1,Math.round(Math.max(0,track.scrollWidth-track.clientWidth)/Math.max(1,step()))+1):items.length;
 const paint=()=>{
  const total=count();
  buttons.forEach((button,index)=>{const on=index===current;button.classList.toggle('is-active',on);button.setAttribute('aria-current',on?'true':'false')});
  if(carousel){if(previous)previous.disabled=!autoplay&&current<=0;if(next)next.disabled=!autoplay&&current>=total-1}
  else items.forEach((item,index)=>{const on=index===current;item.classList.toggle('is-active',on);item.setAttribute('aria-hidden',on?'false':'true');item.inert=!on});
  root.classList.toggle('is-single',total<2);
 };
 const build=()=>{
  if(!dots)return;const total=count();if(buttons.length===total)return;
  dots.textContent='';buttons=[...Array(total)].map((_,index)=>{const button=document.createElement('button');button.type='button';button.className='pc-slider-dot';button.setAttribute('aria-label',`Go to slide ${index+1}`);button.addEventListener('click',()=>{go(index);restart()});dots.append(button);return button});
  current=Math.min(current,total-1);paint();
 };
 const go=index=>{
  const total=count();current=carousel&&!autoplay?Math.max(0,Math.min(total-1,index)):(index%total+total)%total;
  if(carousel)track.scrollTo({left:current*step(),behavior:reduce?'auto':'smooth'});
  paint();
 };
 const stop=()=>{clearInterval(timer);timer=0};
 const restart=()=>{stop();if(autoplay&&!held&&!document.hidden)timer=setInterval(()=>go(current+1),interval)};
 const setPlaying=on=>{autoplay=on;if(pause){pause.setAttribute('aria-pressed',on?'false':'true');pause.setAttribute('aria-label',on?'Pause':'Play');pause.classList.toggle('is-paused',!on)}if(!carousel)track.setAttribute('aria-live',on?'off':'polite');paint();restart()};
 previous?.addEventListener('click',()=>{go(current-1);restart()});
 next?.addEventListener('click',()=>{go(current+1);restart()});
 pause?.addEventListener('click',()=>setPlaying(!autoplay));
 root.addEventListener('mouseenter',()=>{held=true;stop()});root.addEventListener('mouseleave',()=>{held=false;restart()});
 root.addEventListener('focusin',()=>{held=true;stop()});root.addEventListener('focusout',event=>{if(!root.contains(event.relatedTarget)){held=false;restart()}});
 document.addEventListener('visibilitychange',restart);
 root.addEventListener('keydown',event=>{
  const map={ArrowLeft:current-1,ArrowRight:current+1,Home:0,End:count()-1};
  if(event.key in map&&!/^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName)){event.preventDefault();go(map[event.key]);restart()}
 });
 if(carousel){
  let wait=0;track.addEventListener('scroll',()=>{clearTimeout(wait);wait=setTimeout(()=>{current=Math.round(track.scrollLeft/Math.max(1,step()));paint()},90)},{passive:true});
  addEventListener('resize',()=>{buttons=[];build()});
 }else{
  let startX=0,startY=0;
  track.addEventListener('touchstart',event=>{startX=event.touches[0].clientX;startY=event.touches[0].clientY},{passive:true});
  track.addEventListener('touchend',event=>{const dx=event.changedTouches[0].clientX-startX,dy=event.changedTouches[0].clientY-startY;if(Math.abs(dx)>40&&Math.abs(dx)>Math.abs(dy)){go(current+(dx<0?1:-1));restart()}},{passive:true});
 }
 build();paint();setPlaying(autoplay);
}
function counters(){
 const nodes=[...document.querySelectorAll('[data-pc-count]')].filter(ready);
 if(reduce||!('IntersectionObserver' in window))return;
 const run=node=>{
  const match=(node.textContent||'').trim().match(/^([^\d]*)([\d][\d,]*(?:\.\d+)?)(.*)$/);if(!match)return;
  const [,prefix,digits,suffix]=match,target=parseFloat(digits.replace(/,/g,'')),decimals=(digits.split('.')[1]||'').length,commas=digits.includes(',');
  if(!isFinite(target)||target===0)return;
  const format=value=>prefix+(commas?value.toLocaleString('en-US',{minimumFractionDigits:decimals,maximumFractionDigits:decimals}):value.toFixed(decimals))+suffix;
  const start=performance.now(),length=1400;
  const frame=now=>{const t=Math.min(1,(now-start)/length),eased=1-Math.pow(1-t,3);node.textContent=format(target*eased);if(t<1)requestAnimationFrame(frame);else node.textContent=prefix+digits+suffix};
  requestAnimationFrame(frame);
 };
 const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){observer.unobserve(entry.target);run(entry.target)}}),{threshold:.4});
 nodes.forEach(node=>observer.observe(node));
}
function searches(){
 document.querySelectorAll('[data-pc-search]').forEach(form=>{
  if(!ready(form))return;
  const input=form.querySelector('input[name=q]'),status=form.querySelector('.pc-search-status'),section=form.closest('section');
  if(!input)return;
  const cards=()=>[...document.querySelectorAll('.pc-card')].filter(card=>!card.closest('[data-pc-interactive]')&&!(section&&section.contains(card))&&(!section||section.compareDocumentPosition(card)&Node.DOCUMENT_POSITION_FOLLOWING));
  input.addEventListener('input',()=>{
   const words=input.value.toLowerCase().trim().split(/\s+/).filter(Boolean),list=cards();let shown=0;
   list.forEach(card=>{const text=(card.textContent||'').toLowerCase(),hit=words.every(word=>text.includes(word));card.classList.toggle('pc-search-miss',!hit);if(hit)shown++});
   if(status){status.hidden=!words.length||!list.length;status.textContent=(shown?`${shown} ${shown===1?'item matches':'items match'} on this page.`:'Nothing on this page matches.')+' Press Enter to search the whole site.'}
  });
 });
}
function cartCounts(){document.querySelectorAll('[data-pc-cart-count]').forEach(badge=>{const value=(badge.textContent||'').trim();badge.hidden=value===''||value==='0'||value.includes('{')})}
function start(){cartCounts();menus();searches();document.querySelectorAll('[data-pc-interactive]').forEach(slider);counters()}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
JS;
    }
}
