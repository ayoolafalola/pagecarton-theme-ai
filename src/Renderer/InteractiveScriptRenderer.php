<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

final class InteractiveScriptRenderer
{
    public function render(): string
    {
        return <<<'JS'
document.addEventListener('DOMContentLoaded',()=>{
 document.querySelectorAll('[data-pc-menu-toggle]').forEach(button=>{
  if(button.dataset.pcReady==='1')return;button.dataset.pcReady='1';
  button.addEventListener('click',()=>{const header=button.closest('.pc-header');if(!header)return;const open=!header.classList.contains('is-open');header.classList.toggle('is-open',open);button.setAttribute('aria-expanded',open?'true':'false')});
 });
 document.querySelectorAll('[data-pc-interactive]').forEach(root=>{
  if(root.dataset.pcReady==='1')return;root.dataset.pcReady='1';
  const track=root.querySelector('[data-pc-track]'),items=track?[...track.querySelectorAll('.pc-card')]:[];
  const previous=root.querySelector('[data-pc-previous]'),next=root.querySelector('[data-pc-next]'),dots=root.querySelector('[data-pc-dots]');
  if(!track||!items.length)return;
  if(root.dataset.pcInteractive==='carousel'){
   const move=direction=>{const item=items[0],gap=parseFloat(getComputedStyle(track).gap)||0;track.scrollBy({left:direction*(item.getBoundingClientRect().width+gap),behavior:'smooth'})};
   previous?.addEventListener('click',()=>move(-1));next?.addEventListener('click',()=>move(1));return;
  }
  let current=0,timer;const buttons=items.map((_,index)=>{const button=document.createElement('button');button.type='button';button.className='pc-slider-dot';button.setAttribute('aria-label',`Show slide ${index+1}`);button.addEventListener('click',()=>show(index));dots?.append(button);return button});
  const show=index=>{current=(index+items.length)%items.length;items.forEach((item,itemIndex)=>{const active=itemIndex===current;item.classList.toggle('is-active',active);item.setAttribute('aria-hidden',active?'false':'true')});buttons.forEach((button,buttonIndex)=>button.classList.toggle('is-active',buttonIndex===current))};
  const stop=()=>{if(timer)clearInterval(timer)};const start=()=>{stop();if(root.dataset.pcAutoplay==='true'&&!matchMedia('(prefers-reduced-motion: reduce)').matches)timer=setInterval(()=>show(current+1),Math.max(2000,Number(root.dataset.pcInterval)||5000))};
  previous?.addEventListener('click',()=>{show(current-1);start()});next?.addEventListener('click',()=>{show(current+1);start()});root.addEventListener('mouseenter',stop);root.addEventListener('mouseleave',start);root.addEventListener('focusin',stop);root.addEventListener('focusout',start);root.addEventListener('keydown',event=>{if(event.key==='ArrowLeft')show(current-1);if(event.key==='ArrowRight')show(current+1)});show(0);start();
 });
});
JS;
    }
}
