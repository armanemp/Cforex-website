(() => {
  'use strict';
  delete document.documentElement.dataset.cforexTheme;
  const header = document.querySelector('.cf-site-header');
  const menuToggle = document.querySelector('[data-cforex-menu-toggle]');
  const menu = menuToggle ? document.getElementById(menuToggle.getAttribute('aria-controls')) : null;
  const mobileQuery = window.matchMedia('(max-width: 900px)');

  const closeMenu = (returnFocus = false) => {
    if (!menuToggle || !menu) return;
    menu.classList.remove('is-open');
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute('aria-label', menuToggle.dataset.openLabel || 'Open menu');
    const textNode = menuToggle.querySelector('.screen-reader-text');
    if (textNode) textNode.textContent = menuToggle.dataset.openLabel || 'Open menu';
    if (returnFocus) menuToggle.focus();
  };
  const openMenu = () => {
    if (!menuToggle || !menu) return;
    menu.classList.add('is-open');
    menuToggle.setAttribute('aria-expanded', 'true');
    menuToggle.setAttribute('aria-label', menuToggle.dataset.closeLabel || 'Close menu');
    const textNode = menuToggle.querySelector('.screen-reader-text');
    if (textNode) textNode.textContent = menuToggle.dataset.closeLabel || 'Close menu';
    const firstLink = menu.querySelector('a');
    if (firstLink && mobileQuery.matches) firstLink.focus();
  };

  if (menuToggle && menu) {
    menuToggle.addEventListener('click', () => {
      menuToggle.getAttribute('aria-expanded') === 'true' ? closeMenu() : openMenu();
    });
    menu.addEventListener('click', (event) => {
      if (event.target.closest('a') && mobileQuery.matches) closeMenu();
    });
    document.addEventListener('click', (event) => {
      if (mobileQuery.matches && menuToggle.getAttribute('aria-expanded') === 'true' && header && !header.contains(event.target)) closeMenu();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      if (menuToggle.getAttribute('aria-expanded') === 'true') closeMenu(true);
      document.querySelectorAll('.cforex-language-switcher[open]').forEach((el) => el.removeAttribute('open'));
    });
    const onViewportChange = (event) => { if (!event.matches) closeMenu(); };
    if (typeof mobileQuery.addEventListener === 'function') mobileQuery.addEventListener('change', onViewportChange);
    else if (typeof mobileQuery.addListener === 'function') mobileQuery.addListener(onViewportChange);
  }

    // CFOREX Atlas XAUUSD chart preview. Synthetic candles are clearly marked as demo data.
  document.querySelectorAll('[data-cforex-chart-widget]').forEach((root) => {
    const canvas=root.querySelector('[data-cf-price-chart]');
    if(!canvas||canvas.dataset.initialized==='true') return;
    const ctx=canvas.getContext('2d',{alpha:false});
    if(!ctx) return;
    canvas.dataset.initialized='true';

    const priceOutput=root.querySelector('[data-cf-live-price]');
    const sideOutput=root.querySelector('[data-cf-position-side]');
    const slOutput=root.querySelector('[data-cf-sl-price]');
    const slStateOutput=root.querySelector('[data-cf-sl-state]');
    const tpOutput=root.querySelector('[data-cf-tp-price]');
    const sessionOutput=root.querySelector('[data-cf-session]');
    const reducedMotion=window.matchMedia('(prefers-reduced-motion: reduce)');

    const BASE_PRICE=3657.75;
    const BAR_SECONDS=300;
    const MAX_HISTORY=240;
    const PIVOT_STRENGTH=4;
    const SWING_ATR_FACTOR=2.35;
    const SCROLL_SPEED=0.024;
    const UP='#26a69a';
    const DOWN='#ef5350';
    const TEAL='#32c5d2';
    const ORANGE='#ffad62';
    const PURPLE='#a78bfa';
    const GRID='rgba(144,164,186,.105)';

    let width=0,height=0,ratio=1,frameId=0,lastFrame=0,lastDomPaint=0;
    let scrollOffset=0,quotePhase=0,visible=true,pageVisible=document.visibilityState!=='hidden',running=false;
    let pointer=null,bounds=null,bars=[],liveBar=null,atr=2.8,position=null;
    let structure={swings:[],gaps:[],supply:null,demand:null,latestPivot:null};

    const clamp=(n,min,max)=>Math.max(min,Math.min(max,n));
    function randomAt(index,salt) {
      const raw=Math.sin(index*127.1+salt*311.7)*43758.5453123;
      return raw-Math.floor(raw);
    }
    function formatPrice(value) {
      return Number(value).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g,',');
    }
    function formatTime(seconds) {
      const d=new Date(seconds*1000);
      return String(d.getUTCHours()).padStart(2,'0')+':'+String(d.getUTCMinutes()).padStart(2,'0');
    }
    function formatSession(seconds) {
      const d=new Date(seconds*1000);
      const months=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
      return String(d.getUTCDate()).padStart(2,'0')+' '+months[d.getUTCMonth()]+' '+
        String(d.getUTCFullYear()).slice(-2)+' · UTC';
    }

    function makeBar(index,previousClose,time) {
      const drift=.34*Math.sin(index*.115)+.18*Math.sin(index*.37);
      const impulse=(randomAt(index,9)-.5)*4.15;
      const open=previousClose+(randomAt(index,1)-.5)*1.25;
      const close=previousClose+drift+impulse;
      const top=Math.max(open,close),bottom=Math.min(open,close);
      return {
        index,time,open,
        high:top+.38+randomAt(index,2)*1.35,
        low:bottom-.38-randomAt(index,3)*1.45,
        close,
        volume:75+Math.abs(close-open)*92+randomAt(index,4)*185
      };
    }
    function buildHistory() {
      const result=[];
      const start=Math.floor(Date.UTC(2026,11,18,6,0,0)/1000);
      let close=3677.5;
      for(let i=0;i<190;i+=1) {
        const bar=makeBar(i,close,start+i*BAR_SECONDS);
        result.push(bar);
        close=bar.close;
      }
      const offset=BASE_PRICE-result[result.length-1].close;
      result.forEach((bar)=>{
        bar.open+=offset;bar.high+=offset;bar.low+=offset;bar.close+=offset;
      });
      return result;
    }
    function createLiveBar(previous) {
      const open=previous.close,baseVolume=95+randomAt(previous.index+1,8)*70;
      return {
        index:previous.index+1,time:previous.time+BAR_SECONDS,open,
        high:open+.28,low:open-.28,close:open,volume:baseVolume,baseVolume
      };
    }
    function updateLiveBar(elapsed) {
      quotePhase+=Math.max(0,elapsed)*.00105;
      const wave=Math.sin(quotePhase*1.18)*.78+
        Math.sin(quotePhase*2.63+.7)*.31+Math.sin(quotePhase*.43)*.22;
      liveBar.close=liveBar.open+wave;
      liveBar.high=Math.max(liveBar.high,liveBar.close,liveBar.open+.12);
      liveBar.low=Math.min(liveBar.low,liveBar.close,liveBar.open-.12);
      liveBar.volume=liveBar.baseVolume+Math.abs(liveBar.close-liveBar.open)*48+
        (Math.sin(quotePhase*1.9)+1)*13;
    }
    function calcAtr(source,period) {
      let sum=0,count=0;
      for(let i=Math.max(1,source.length-period);i<source.length;i+=1) {
        const b=source[i],pc=source[i-1].close;
        sum+=Math.max(b.high-b.low,Math.abs(b.high-pc),Math.abs(b.low-pc));
        count+=1;
      }
      return count?sum/count:2.8;
    }
    function findMajorSwings(source,averageRange) {
      const candidates=[];
      for(let i=PIVOT_STRENGTH;i<source.length-PIVOT_STRENGTH;i+=1) {
        const b=source[i];let high=true,low=true;
        for(let k=1;k<=PIVOT_STRENGTH;k+=1) {
          if(b.high<=source[i-k].high||b.high<=source[i+k].high) high=false;
          if(b.low>=source[i-k].low||b.low>=source[i+k].low) low=false;
          if(!high&&!low) break;
        }
        if(high&&low) {
          if(b.close>=b.open) low=false;
          else high=false;
        }
        if(high) candidates.push({type:'high',index:b.index,price:b.high});
        if(low) candidates.push({type:'low',index:b.index,price:b.low});
      }
      const minReversal=Math.max(averageRange*SWING_ATR_FACTOR,5.25);
      const major=[];
      candidates.forEach((pivot)=>{
        const previous=major[major.length-1];
        if(!previous) {major.push(pivot);return;}
        if(pivot.type===previous.type) {
          const moreExtreme=pivot.type==='high'?pivot.price>previous.price:pivot.price<previous.price;
          if(moreExtreme) major[major.length-1]=pivot;
          return;
        }
        if(Math.abs(pivot.price-previous.price)>=minReversal) major.push(pivot);
      });
      return major.slice(-8);
    }
    function findFvg(source,averageRange) {
      const zones=[],minimum=Math.max(averageRange*.14,.55),from=Math.max(2,source.length-90);
      for(let i=from;i<source.length;i+=1) {
        const first=source[i-2],third=source[i];
        if(third.low>first.high+minimum) {
          let fill=null;
          for(let j=i+1;j<source.length;j+=1) if(source[j].low<=first.high){fill=source[j].index;break;}
          zones.push({type:'bullish',index:third.index,lower:first.high,upper:third.low,
            endIndex:fill===null?source[source.length-1].index+7:fill,mitigated:fill!==null});
        }
        if(third.high<first.low-minimum) {
          let fill=null;
          for(let j=i+1;j<source.length;j+=1) if(source[j].high>=first.low){fill=source[j].index;break;}
          zones.push({type:'bearish',index:third.index,lower:third.high,upper:first.low,
            endIndex:fill===null?source[source.length-1].index+7:fill,mitigated:fill!==null});
        }
      }
      return zones.slice(-5);
    }
    function openPosition(entry,side,averageRange) {
      const risk=Math.max(averageRange*1.2,4.25),isBuy=side==='buy';
      return {
        side,entry,
        initialStop:isBuy?entry-risk:entry+risk,
        stop:isBuy?entry-risk:entry+risk,
        target:isBuy?entry+risk*2.15:entry-risk*2.15,
        best:entry,trailDistance:risk*.92
      };
    }
    function refreshStructure() {
      atr=calcAtr(bars,14);
      const swings=findMajorSwings(bars,atr),gaps=findFvg(bars,atr);
      const high=[...swings].reverse().find((p)=>p.type==='high')||null;
      const low=[...swings].reverse().find((p)=>p.type==='low')||null;
      const latestPivot=swings[swings.length-1]||null;
      structure={
        swings,gaps,latestPivot,
        supply:high?{price:high.price,index:high.index}:null,
        demand:low?{price:low.price,index:low.index}:null
      };
      // Confirmed swing high => SELL; confirmed swing low => BUY.
      const desiredSide=latestPivot?(latestPivot.type==='high'?'sell':'buy'):'buy';
      if(!position||position.side!==desiredSide) position=openPosition(liveBar.close,desiredSide,atr);
    }
    function advancePosition(price) {
      const isBuy=position.side==='buy';
      const stopped=isBuy?price<=position.stop:price>=position.stop;
      const reached=isBuy?price>=position.target:price<=position.target;
      if(stopped||reached) position=openPosition(price,position.side,atr);
      const gap=Math.max(.65,atr*.12);
      if(isBuy) {
        position.best=Math.max(position.best,price);
        const next=Math.max(position.initialStop,position.best-position.trailDistance);
        position.stop=Math.max(position.stop,Math.min(next,price-gap));
      } else {
        position.best=Math.min(position.best,price);
        const next=Math.min(position.initialStop,position.best+position.trailDistance);
        position.stop=Math.min(position.stop,Math.max(next,price+gap));
      }
    }
    function niceStep(value) {
      const power=Math.pow(10,Math.floor(Math.log10(Math.max(value,.01))));
      const fraction=value/power;
      return power*(fraction<=1?1:fraction<=2?2:fraction<=2.5?2.5:fraction<=5?5:10);
    }

    function drawPill(x,y,label,color,railWidth) {
      const h=18;
      ctx.font='700 8px Inter,Arial,sans-serif';
      const w=Math.min(railWidth-8,ctx.measureText(label).width+11);
      ctx.fillStyle='rgba(5,12,20,.98)';ctx.fillRect(x,y,w,h);
      ctx.strokeStyle=color;ctx.lineWidth=1;ctx.strokeRect(x+.5,y+.5,w-1,h-1);
      ctx.fillStyle=color;ctx.fillText(label,x+5,y+12);
    }
    function drawPriceRailTags(items,axisX,axisWidth,plotTop,priceBottom,plotRight) {
      const h=18,gap=3,minTop=plotTop+2,maxTop=priceBottom-h-2;
      const placed=items.filter((item)=>Number.isFinite(item.y))
        .sort((a,b)=>a.y-b.y)
        .map((item)=>({...item,top:clamp(item.y-h/2,minTop,maxTop)}));
      for(let i=1;i<placed.length;i+=1) placed[i].top=Math.max(placed[i].top,placed[i-1].top+h+gap);
      if(placed.length&&placed[placed.length-1].top>maxTop) {
        const overflow=placed[placed.length-1].top-maxTop;
        placed.forEach((item)=>{item.top-=overflow;});
        for(let i=placed.length-2;i>=0;i-=1) placed[i].top=Math.min(placed[i].top,placed[i+1].top-h-gap);
      }
      if(placed.length&&placed[0].top<minTop) {
        placed[0].top=minTop;
        for(let i=1;i<placed.length;i+=1) placed[i].top=Math.max(placed[i].top,placed[i-1].top+h+gap);
      }
      placed.forEach((item)=>{
        ctx.save();ctx.strokeStyle=item.color;ctx.globalAlpha=.72;ctx.lineWidth=1;ctx.setLineDash([2,3]);
        ctx.beginPath();ctx.moveTo(plotRight+1,item.y);ctx.lineTo(axisX+4,item.top+h/2);ctx.stroke();ctx.setLineDash([]);
        drawPill(axisX+4,item.top,item.label,item.color,axisWidth-5);ctx.restore();
      });
      return placed;
    }
    function drawSwingArrow(x,y,type,plotTop,priceBottom) {
      if(x<bounds.plotLeft+5||x>bounds.plotRight-5||y<plotTop+11||y>priceBottom-11)return;
      const high=type==='high',color=high?ORANGE:TEAL;
      ctx.save();ctx.strokeStyle=color;ctx.fillStyle=color;ctx.lineWidth=2.8;
      ctx.lineCap='round';ctx.lineJoin='round';ctx.shadowColor=color;ctx.shadowBlur=6;
      if(high) {
        ctx.beginPath();ctx.moveTo(x,y-22);ctx.lineTo(x,y-8);ctx.stroke();
        ctx.beginPath();ctx.moveTo(x-6,y-10);ctx.lineTo(x,y);ctx.lineTo(x+6,y-10);ctx.closePath();ctx.fill();
      } else {
        ctx.beginPath();ctx.moveTo(x,y+22);ctx.lineTo(x,y+8);ctx.stroke();
        ctx.beginPath();ctx.moveTo(x-6,y+10);ctx.lineTo(x,y);ctx.lineTo(x+6,y+10);ctx.closePath();ctx.fill();
      }
      ctx.restore();
    }
    function drawZones(xFor,yFor,plotRight,plotTop,priceBottom) {
      const depth=Math.max(atr*.78,1.65);
      const zones=[
        structure.supply&&{item:structure.supply,top:structure.supply.price,bottom:structure.supply.price-depth,
          fill:'rgba(255,173,98,.075)',line:'rgba(255,173,98,.34)'},
        structure.demand&&{item:structure.demand,top:structure.demand.price+depth,bottom:structure.demand.price,
          fill:'rgba(50,197,210,.075)',line:'rgba(50,197,210,.34)'}
      ].filter(Boolean);
      zones.forEach((zone)=>{
        const x=Math.max(bounds.plotLeft,xFor(zone.item.index));
        if(x>=plotRight)return;
        const top=clamp(yFor(zone.top),plotTop,priceBottom),bottom=clamp(yFor(zone.bottom),plotTop,priceBottom);
        if(Math.abs(bottom-top)<1)return;
        ctx.fillStyle=zone.fill;ctx.fillRect(x,Math.min(top,bottom),plotRight-x,Math.abs(bottom-top));
        ctx.strokeStyle=zone.line;ctx.lineWidth=1;ctx.setLineDash([3,5]);
        ctx.beginPath();ctx.moveTo(x,top);ctx.lineTo(plotRight,top);ctx.moveTo(x,bottom);ctx.lineTo(plotRight,bottom);
        ctx.stroke();ctx.setLineDash([]);
      });
    }
    function drawFvg(xFor,yFor,plotRight,plotTop,priceBottom) {
      structure.gaps.forEach((zone)=>{
        const left=Math.max(bounds.plotLeft,xFor(zone.index-2)),right=Math.min(plotRight,xFor(zone.endIndex));
        if(right<=left)return;
        const top=clamp(Math.min(yFor(zone.upper),yFor(zone.lower)),plotTop,priceBottom);
        const bottom=clamp(Math.max(yFor(zone.upper),yFor(zone.lower)),plotTop,priceBottom);
        if(bottom-top<1)return;
        const bull=zone.type==='bullish';
        ctx.save();
        ctx.fillStyle=bull?(zone.mitigated?'rgba(50,197,210,.035)':'rgba(50,197,210,.105)')
          :(zone.mitigated?'rgba(167,139,250,.035)':'rgba(167,139,250,.11)');
        ctx.fillRect(left,top,right-left,bottom-top);
        ctx.strokeStyle=bull?'rgba(50,197,210,.52)':'rgba(167,139,250,.52)';
        ctx.lineWidth=1;ctx.setLineDash([3,4]);ctx.strokeRect(left+.5,top+.5,Math.max(1,right-left-1),Math.max(1,bottom-top-1));
        ctx.restore();
      });
    }
    function drawCandles(source,xFor,yFor,step,plotLeft,plotRight) {
      const w=Math.max(3.6,Math.min(8.2,step*.66));
      source.forEach((bar)=>{
        const x=xFor(bar.index);
        if(x<plotLeft-step||x>plotRight+step)return;
        const bull=bar.close>=bar.open,color=bull?UP:DOWN;
        const highY=yFor(bar.high),lowY=yFor(bar.low),openY=yFor(bar.open),closeY=yFor(bar.close);
        const top=Math.min(openY,closeY),h=Math.max(1.6,Math.abs(closeY-openY));
        ctx.strokeStyle=bull?'rgba(68,190,174,.96)':'rgba(239,83,80,.96)';
        ctx.lineWidth=1.15;ctx.beginPath();ctx.moveTo(Math.round(x)+.5,highY);ctx.lineTo(Math.round(x)+.5,lowY);ctx.stroke();
        ctx.fillStyle=color;ctx.fillRect(Math.round(x-w/2),top,Math.round(w),h);
        ctx.strokeStyle=bull?'rgba(89,211,190,.9)':'rgba(255,122,116,.9)';
        ctx.lineWidth=.8;ctx.strokeRect(Math.round(x-w/2)+.5,top+.5,Math.max(1,Math.round(w)-1),Math.max(1,h-1));
      });
    }
    function drawVolume(source,xFor,step,top,bottom,plotLeft,plotRight) {
      const max=Math.max(1,...source.map((bar)=>bar.volume)),w=Math.max(3,Math.min(8,step*.66)),available=bottom-top-5;
      source.forEach((bar)=>{
        const x=xFor(bar.index);if(x<plotLeft-step||x>plotRight+step)return;
        const h=Math.max(1,bar.volume/max*available);
        ctx.fillStyle=bar.close>=bar.open?'rgba(38,166,154,.42)':'rgba(239,83,80,.38)';
        ctx.fillRect(Math.round(x-w/2),bottom-h,w,h);
      });
    }
    function drawEma(source,xFor,yFor,period,plotLeft,plotRight) {
      if(source.length<period)return;
      const alpha=2/(period+1);let ema=source[0].close;const points=[];
      source.forEach((bar)=>{ema=bar.close*alpha+ema*(1-alpha);points.push({x:xFor(bar.index),y:yFor(ema)});});
      ctx.save();ctx.strokeStyle='rgba(244,190,93,.78)';ctx.lineWidth=1.4;ctx.beginPath();
      let started=false;
      points.forEach((p)=>{
        if(p.x<plotLeft-8||p.x>plotRight+8)return;
        if(!started){ctx.moveTo(p.x,p.y);started=true;}else ctx.lineTo(p.x,p.y);
      });
      if(started)ctx.stroke();ctx.restore();
    }
    function drawCrosshair(plotLeft,plotRight,plotTop,priceBottom) {
      if(!pointer||pointer.x<plotLeft||pointer.x>plotRight||pointer.y<plotTop||pointer.y>priceBottom)return;
      ctx.save();ctx.strokeStyle='rgba(206,220,235,.62)';ctx.lineWidth=1;ctx.setLineDash([3,4]);
      ctx.beginPath();ctx.moveTo(pointer.x+.5,plotTop);ctx.lineTo(pointer.x+.5,priceBottom);
      ctx.moveTo(plotLeft,pointer.y+.5);ctx.lineTo(plotRight,pointer.y+.5);ctx.stroke();
      ctx.setLineDash([]);ctx.restore();
    }

    function draw(timestamp,elapsed) {
      if(!width||!height||!liveBar)return;
      if(elapsed>0){scrollOffset+=elapsed*SCROLL_SPEED;updateLiveBar(elapsed);}
      const axisWidth=clamp(width*.16,68,84),plotLeft=width<440?12:17;
      const axisX=width-axisWidth,plotRight=axisX-1,plotTop=39,timeHeight=25;
      const volumeHeight=clamp(height*.17,44,60),volumeBottom=height-timeHeight-4;
      const volumeTop=volumeBottom-volumeHeight,priceBottom=volumeTop-13;
      const plotWidth=plotRight-plotLeft,step=clamp(plotWidth/43,7.5,11.5),futureGap=step*4.5;
      while(scrollOffset>=step){
        scrollOffset-=step;
        bars.push({index:liveBar.index,time:liveBar.time,open:liveBar.open,high:liveBar.high,
          low:liveBar.low,close:liveBar.close,volume:liveBar.volume});
        if(bars.length>MAX_HISTORY)bars.shift();
        liveBar=createLiveBar(bars[bars.length-1]);quotePhase=0;refreshStructure();
      }
      advancePosition(liveBar.close);
      const slots=Math.max(18,Math.floor((plotWidth-futureGap)/step)+1);
      const firstIndex=liveBar.index-slots+1;
      const shown=bars.filter((bar)=>bar.index>=firstIndex).concat([liveBar]);
      const current=liveBar.close;
      const minRaw=Math.min(...shown.map((bar)=>bar.low),position.stop,position.target);
      const maxRaw=Math.max(...shown.map((bar)=>bar.high),position.stop,position.target);
      const pad=Math.max(atr*1.05,(maxRaw-minRaw)*.075,1.5);
      const minPrice=minRaw-pad,maxPrice=maxRaw+pad,priceRange=Math.max(.5,maxPrice-minPrice);
      const yFor=(value)=>priceBottom-((value-minPrice)/priceRange)*(priceBottom-plotTop);
      const xFor=(index)=>plotLeft+(index-firstIndex)*step+step/2-scrollOffset;
      bounds={plotLeft,plotRight,axisX,axisWidth,plotTop,priceBottom,volumeTop,volumeBottom};

      ctx.setTransform(ratio,0,0,ratio,0,0);ctx.clearRect(0,0,width,height);
      ctx.fillStyle='#09121d';ctx.fillRect(0,0,width,height);
      // Dedicated price rail is outside the candle plot; latest candle keeps its own breathing room.
      ctx.fillStyle='#0c1724';ctx.fillRect(axisX,0,axisWidth,height);
      ctx.strokeStyle='rgba(144,164,186,.18)';ctx.lineWidth=1;ctx.beginPath();
      ctx.moveTo(axisX+.5,0);ctx.lineTo(axisX+.5,height);ctx.stroke();

      ctx.strokeStyle=GRID;ctx.lineWidth=1;
      const tick=niceStep(priceRange/5.5),firstTick=Math.ceil(minPrice/tick)*tick,tickRows=[];
      for(let value=firstTick;value<=maxPrice;value+=tick){
        const y=yFor(value);if(y<plotTop||y>priceBottom)continue;
        ctx.beginPath();ctx.moveTo(plotLeft,Math.round(y)+.5);ctx.lineTo(plotRight,Math.round(y)+.5);ctx.stroke();
        tickRows.push({value,y});
      }
      for(let i=0;i<=5;i+=1){
        const x=plotLeft+plotWidth/5*i;ctx.beginPath();ctx.moveTo(Math.round(x)+.5,plotTop);ctx.lineTo(Math.round(x)+.5,priceBottom);ctx.stroke();
      }
      drawZones(xFor,yFor,plotRight,plotTop,priceBottom);
      drawFvg(xFor,yFor,plotRight,plotTop,priceBottom);
      drawCandles(shown,xFor,yFor,step,plotLeft,plotRight);
      drawEma(shown,xFor,yFor,20,plotLeft,plotRight);
      drawVolume(shown,xFor,step,volumeTop,volumeBottom,plotLeft,plotRight);
      structure.swings.forEach((pivot)=>{
        const x=xFor(pivot.index);if(x>=plotLeft&&x<=plotRight)drawSwingArrow(x,yFor(pivot.price),pivot.type,plotTop,priceBottom);
      });

      const currentY=yFor(current);
      ctx.save();ctx.strokeStyle='rgba(215,229,241,.82)';ctx.lineWidth=1;ctx.setLineDash([3,4]);
      ctx.beginPath();ctx.moveTo(plotLeft,currentY+.5);ctx.lineTo(plotRight,currentY+.5);ctx.stroke();
      ctx.setLineDash([]);ctx.restore();

      const buy=position.side==='buy',stopY=yFor(position.stop),targetY=yFor(position.target);
      ctx.save();ctx.lineWidth=1.35;ctx.setLineDash([5,4]);
      ctx.strokeStyle=ORANGE;ctx.beginPath();ctx.moveTo(plotLeft,stopY);ctx.lineTo(plotRight,stopY);ctx.stroke();
      ctx.strokeStyle=TEAL;ctx.beginPath();ctx.moveTo(plotLeft,targetY);ctx.lineTo(plotRight,targetY);ctx.stroke();
      ctx.setLineDash([]);ctx.restore();

      const placed=drawPriceRailTags([
        {label:formatPrice(current),color:'#c4e1f8',y:currentY},
        {label:'SL '+formatPrice(position.stop),color:ORANGE,y:stopY},
        {label:'TP '+formatPrice(position.target),color:TEAL,y:targetY}
      ],axisX,axisWidth,plotTop,priceBottom,plotRight);
      ctx.save();ctx.font='9px Inter,Arial,sans-serif';ctx.fillStyle='#7f91a7';ctx.textAlign='left';
      tickRows.forEach((row)=>{
        if(!placed.some((tag)=>Math.abs(row.y-(tag.top+9))<12))ctx.fillText(formatPrice(row.value),axisX+7,row.y+3);
      });ctx.restore();

      // Volume and time axes are separate from the price scale.
      ctx.strokeStyle='rgba(144,164,186,.20)';ctx.beginPath();
      ctx.moveTo(plotLeft,volumeTop-7);ctx.lineTo(plotRight,volumeTop-7);
      ctx.moveTo(plotLeft,volumeBottom+3);ctx.lineTo(plotRight,volumeBottom+3);ctx.stroke();
      ctx.fillStyle='#75889d';ctx.font='700 8px Inter,Arial,sans-serif';ctx.textAlign='left';
      ctx.fillText('VOL',plotLeft+2,volumeTop+10);
      ctx.textAlign='right';ctx.fillText('UTC',axisX-7,height-8);
      ctx.font='9px Inter,Arial,sans-serif';ctx.fillStyle='#8294a8';ctx.textAlign='center';
      for(let i=0;i<=5;i+=1){
        const x=plotLeft+plotWidth/5*i;
        const index=Math.round(firstIndex+(x-plotLeft+scrollOffset-step/2)/step);
        const bar=shown.find((item)=>item.index===index)||
          shown.reduce((best,item)=>Math.abs(item.index-index)<Math.abs(best.index-index)?item:best,shown[0]);
        if(bar)ctx.fillText(formatTime(bar.time),x,height-8);
      }
      drawCrosshair(plotLeft,plotRight,plotTop,priceBottom);

      ctx.textAlign='left';ctx.font='700 8px Inter,Arial,sans-serif';ctx.fillStyle='#8fa2b6';
      const ohlc='O '+formatPrice(liveBar.open)+'   H '+formatPrice(liveBar.high)+'   L '+formatPrice(liveBar.low)+'   C '+formatPrice(liveBar.close);
      ctx.fillText(ohlc,plotLeft+2,20,Math.max(120,plotWidth-12));

      if(timestamp-lastDomPaint>80){
        if(priceOutput)priceOutput.textContent=formatPrice(current);
        if(sideOutput){
          sideOutput.textContent=buy?root.dataset.buyLabel:root.dataset.sellLabel;
          sideOutput.classList.toggle('is-sell',!buy);
        }
        if(slOutput)slOutput.textContent=formatPrice(position.stop);
        if(tpOutput)tpOutput.textContent=formatPrice(position.target);
        if(slStateOutput){
          const locked=buy?position.stop>=position.entry:position.stop<=position.entry;
          slStateOutput.textContent=locked?root.dataset.lockedLabel:root.dataset.trailingLabel;
        }
        if(sessionOutput)sessionOutput.textContent=formatSession(liveBar.time);
        lastDomPaint=timestamp;
      }
    }
    function resize(){
      const rect=canvas.getBoundingClientRect();width=Math.max(1,rect.width);height=Math.max(1,rect.height);
      ratio=Math.min(2,Math.max(1,window.devicePixelRatio||1));
      const w=Math.round(width*ratio),h=Math.round(height*ratio);
      if(canvas.width!==w||canvas.height!==h){canvas.width=w;canvas.height=h;}
      draw(performance.now(),0);
    }
    function tick(time){
      if(!running||!visible||!pageVisible||reducedMotion.matches)return;
      const elapsed=lastFrame?Math.min(45,time-lastFrame):0;lastFrame=time;draw(time,elapsed);
      frameId=window.requestAnimationFrame(tick);
    }
    function start(){
      if(running||!visible||!pageVisible||reducedMotion.matches)return;
      running=true;lastFrame=0;frameId=window.requestAnimationFrame(tick);
    }
    function stop(){
      running=false;if(frameId)window.cancelAnimationFrame(frameId);frameId=0;lastFrame=0;
    }

    bars=buildHistory();liveBar=createLiveBar(bars[bars.length-1]);refreshStructure();resize();
    canvas.addEventListener('pointermove',(event)=>{
      const rect=canvas.getBoundingClientRect();pointer={x:event.clientX-rect.left,y:event.clientY-rect.top};
    },{passive:true});
    canvas.addEventListener('pointerleave',()=>{pointer=null;},{passive:true});
    if(typeof ResizeObserver==='function'){const observer=new ResizeObserver(resize);observer.observe(canvas);}
    else window.addEventListener('resize',resize,{passive:true});
    if(typeof IntersectionObserver==='function'){
      const observer=new IntersectionObserver((entries)=>{
        visible=entries.some((entry)=>entry.isIntersecting);if(visible)start();else stop();
      },{threshold:.05});observer.observe(root);
    }else start();
    document.addEventListener('visibilitychange',()=>{
      pageVisible=document.visibilityState!=='hidden';if(pageVisible)start();else stop();
    });
    const onMotionChange=()=>{if(reducedMotion.matches){stop();draw(performance.now(),0);}else start();};
    if(typeof reducedMotion.addEventListener==='function')reducedMotion.addEventListener('change',onMotionChange);
    else if(typeof reducedMotion.addListener==='function')reducedMotion.addListener(onMotionChange);
    start();
  });
})();