"use strict";
document.querySelectorAll(".menu-btn").forEach(b=>b.addEventListener("click",()=>{var n=document.getElementById("nav");var o=n.classList.toggle("open");b.setAttribute("aria-expanded",o)}));
(function(){var c=document.querySelector("[data-vm]");if(!c)return;var t=c.querySelectorAll("[role=tab]"),p=c.querySelectorAll(".vm-panel"),i=0,h=false,rm=matchMedia("(prefers-reduced-motion: reduce)").matches;function go(n){i=n;t.forEach(function(x,k){x.classList.toggle("on",k==n);x.setAttribute("aria-selected",k==n)});p.forEach(function(x,k){x.classList.toggle("on",k==n)});c.setAttribute("data-i",n)}t.forEach(function(x,k){x.addEventListener("click",function(){go(k);h=true})});c.addEventListener("mouseenter",function(){h=true});c.addEventListener("mouseleave",function(){h=false});if(!rm)setInterval(function(){if(!h)go((i+1)%2)},9000)})();
document.querySelectorAll("form[data-next]").forEach(function(f){f.setAttribute("novalidate","");f.addEventListener("submit",function(e){e.preventDefault();var ok=true;f.querySelectorAll("[required]").forEach(function(i){var fl=i.closest(".field");var m=fl&&fl.querySelector(".err");var bad=(i.type==="checkbox")?!i.checked:!i.checkValidity();if(i.dataset.match){var o=f.querySelector("[name="+i.dataset.match+"]");if(o&&o.value!==i.value)bad=true}if(m)m.hidden=!bad;i.setAttribute("aria-invalid",bad);if(bad)ok=false});if(ok){location.href=f.dataset.next}else{var b=f.querySelector("[aria-invalid=true]");if(b)b.focus()}})});
(function(){var c=document.querySelector("[data-carousel]");if(!c)return;var t=c.querySelector(".cr-track"),paused=matchMedia("(prefers-reduced-motion: reduce)").matches,hover=false,pb=c.querySelector("[data-pause]");function step(d){var w=t.querySelector(".slide").getBoundingClientRect().width+24;var max=t.scrollWidth-t.clientWidth;var n=t.scrollLeft+d*w;if(n>max+4)n=0;if(n<0)n=max;t.scrollTo({left:n,behavior:matchMedia("(prefers-reduced-motion: reduce)").matches?"auto":"smooth"})}c.querySelector("[data-next]").addEventListener("click",function(){step(1)});c.querySelector("[data-prev]").addEventListener("click",function(){step(-1)});function sync(){pb.textContent=paused?"Play":"Pause";pb.setAttribute("aria-pressed",paused)}sync();pb.addEventListener("click",function(){paused=!paused;sync()});c.addEventListener("mouseenter",function(){hover=true});c.addEventListener("mouseleave",function(){hover=false});c.addEventListener("focusin",function(){hover=true});c.addEventListener("focusout",function(){hover=false});setInterval(function(){if(!paused&&!hover)step(1)},6000)})();
(function(){var c=document.querySelector(".pside [aria-current]");if(c&&c.scrollIntoView&&matchMedia("(max-width:980px)").matches){var p=c.parentNode;p.scrollLeft=c.offsetLeft-16}})();
document.addEventListener("error",function(e){var t=e.target;if(t&&t.tagName==="IMG"){var f=t.closest("figure");if(f){f.classList.add("ph-empty");t.remove()}}},true);
document.querySelectorAll("figure img").forEach(function(i){if(i.complete&&i.naturalWidth===0){var f=i.closest("figure");if(f){f.classList.add("ph-empty");i.remove()}}});
document.addEventListener("click",function(e){var b=e.target.closest("[data-toggle-pw]");if(b){var i=b.parentNode.querySelector("input");i.type=i.type==="password"?"text":"password";b.textContent=i.type==="password"?"Show":"Hide";return}if(e.target.closest("[data-print]")){window.print()}});
document.addEventListener("submit",function(e){var m=e.target.getAttribute&&e.target.getAttribute("data-confirm");if(m&&!confirm(m))e.preventDefault()});
(function(){var el=document.getElementById("lesson"),b=document.getElementById("rp");if(!el||!b)return;function u(){var r=el.getBoundingClientRect(),h=r.height-window.innerHeight*.5,f=Math.max(0,Math.min(1,(-r.top+120)/Math.max(h,1)));b.style.width=(f*100)+"%"}window.addEventListener("scroll",u,{passive:true});u()})();
(function(){var f=document.querySelector("form[data-quiz]");if(!f)return;var qa=document.getElementById("qa"),bar=document.querySelector("#quizbar .progress"),fs=[].slice.call(f.querySelectorAll("fieldset"));function u(){var n=fs.filter(function(x){return x.querySelector("input:checked")}).length;qa.textContent=n;bar.setAttribute("aria-valuenow",n);bar.firstElementChild.style.width=(n/fs.length*100)+"%"}f.addEventListener("change",u);u()})();
/* Main navigation: disclosure menus with aria-expanded, Escape to close, arrow-key roving focus, accordion on small screens. */
(function(){
  var nav=document.querySelector("[data-nav]");if(!nav)return;
  var dds=[].slice.call(nav.querySelectorAll(".dd")),tops=dds.map(function(d){return d.querySelector("button.top")});
  var wide=matchMedia("(min-width:1181px)"),menuBtn=document.querySelector(".menu-btn");
  function panelOf(d){return d.querySelector(".panel")}
  function links(d){return [].slice.call(panelOf(d).querySelectorAll("a"))}
  function setOpen(d,open){d.classList.toggle("open",open);d.querySelector("button.top").setAttribute("aria-expanded",open?"true":"false")}
  function closeAll(except){dds.forEach(function(d){if(d!==except)setOpen(d,false)})}
  function rove(){tops.forEach(function(b,i){b.tabIndex=(!wide.matches||i===rove.cur)?0:-1})}
  rove.cur=0;rove();wide.addEventListener?wide.addEventListener("change",function(){closeAll();rove()}):0;
  dds.forEach(function(d,i){
    var b=tops[i];
    b.addEventListener("click",function(){var o=!d.classList.contains("open");closeAll(d);setOpen(d,o);rove.cur=i;rove()});
    b.addEventListener("focus",function(){rove.cur=i;rove()});
    d.addEventListener("mouseenter",function(){if(wide.matches&&matchMedia("(hover:hover)").matches){closeAll(d);setOpen(d,true)}});
    d.addEventListener("mouseleave",function(){if(wide.matches&&matchMedia("(hover:hover)").matches&&!d.contains(document.activeElement))setOpen(d,false)});
    d.addEventListener("focusout",function(e){if(e.relatedTarget&&!d.contains(e.relatedTarget))setOpen(d,false)});
    d.addEventListener("keydown",function(e){
      var k=e.key,inPanel=panelOf(d).contains(e.target),ls=links(d),ix=ls.indexOf(document.activeElement);
      if(k==="Escape"){if(d.classList.contains("open")){setOpen(d,false);b.focus();e.preventDefault();e.stopPropagation()}return}
      if(inPanel){
        if(k==="ArrowDown"){ls[(ix+1)%ls.length].focus();e.preventDefault()}
        else if(k==="ArrowUp"){ls[(ix-1+ls.length)%ls.length].focus();e.preventDefault()}
        else if(k==="Home"){ls[0].focus();e.preventDefault()}
        else if(k==="End"){ls[ls.length-1].focus();e.preventDefault()}
        else if(k==="ArrowRight"&&wide.matches){tops[(i+1)%tops.length].focus();closeAll();e.preventDefault()}
        else if(k==="ArrowLeft"&&wide.matches){tops[(i-1+tops.length)%tops.length].focus();closeAll();e.preventDefault()}
        return}
      if(e.target===b){
        if(k==="ArrowDown"||k==="ArrowUp"){closeAll(d);setOpen(d,true);(k==="ArrowDown"?ls[0]:ls[ls.length-1]).focus();e.preventDefault()}
        else if(k==="ArrowRight"&&wide.matches){tops[(i+1)%tops.length].focus();e.preventDefault()}
        else if(k==="ArrowLeft"&&wide.matches){tops[(i-1+tops.length)%tops.length].focus();e.preventDefault()}
        else if(k==="Home"&&wide.matches){tops[0].focus();e.preventDefault()}
        else if(k==="End"&&wide.matches){tops[tops.length-1].focus();e.preventDefault()}
      }
    });
  });
  document.addEventListener("click",function(e){if(!nav.contains(e.target))closeAll()});
  document.addEventListener("keydown",function(e){if(e.key==="Escape"&&nav.classList.contains("open")&&!nav.querySelector(".dd.open")){nav.classList.remove("open");if(menuBtn){menuBtn.setAttribute("aria-expanded","false");menuBtn.focus()}}});
})();
/* Skip link: move focus into the main region so the next Tab starts there. */
document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("[data-skip]");if(!a)return;var m=document.getElementById("main");if(m){m.setAttribute("tabindex","-1");m.focus();e.preventDefault()}});
