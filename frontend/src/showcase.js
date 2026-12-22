import Swiper from 'swiper';
import { A11y, Navigation, Pagination, EffectFade } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/a11y';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import 'swiper/css/effect-fade';
import { gsap } from 'gsap';
import { CustomEase } from 'gsap/CustomEase';
import { mountAbout } from './about.js';
import { mountAwards } from './awards.js';

gsap.registerPlugin(CustomEase);
const entrance = CustomEase.create('ssup-enter', '0.19,0.83,0.23,1');

function mountSSUPPage(root) {
  const controller = new AbortController();
  const dispose = [];
  const cleanup = () => {
    controller.abort();
    dispose.reverse().forEach(stop => stop());
  };
  const listen = (node, event, callback) => node.addEventListener(event, callback, {signal: controller.signal});
  const observe = (callback, options) => {
    const observer = new IntersectionObserver(entries => {
      if (!controller.signal.aborted) callback(entries);
    }, options);
    dispose.push(() => observer.disconnect());
    return observer;
  };
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const mobile = matchMedia('(max-width: 700px)');
  const lifecycle = {listen, motion, mobile, dispose};
  root.querySelectorAll('.prize-rail').forEach(rail => mountAwards(rail, lifecycle));
  const about = root.querySelector('.ss-about');
  if (about) mountAbout(about, lifecycle);
  // Let long ACF copy scroll fully into view before the next panel covers it.
  const panels = root.querySelectorAll('.catalog-stack .catalog-split:not(:last-child,.catalog-tech)');
  if (panels.length && 'ResizeObserver' in window) {
    const stack = matchMedia('(min-width: 701px) and (prefers-reduced-motion: no-preference)');
    const measure = new ResizeObserver(entries => {
      if (!stack.matches) return;
      for (const {target} of entries) {
        target.style.setProperty('--card-height', target.offsetHeight + 'px');
      }
    });
    const updateStack = () => {
      measure.disconnect();
      panels.forEach(panel => {
        if (stack.matches) measure.observe(panel);
        else panel.style.removeProperty('--card-height');
      });
    };
    dispose.push(() => measure.disconnect());
    listen(stack, 'change', updateStack);
    updateStack();
  }
  const photo = root.querySelector('a.catalog-photo');
  const lightbox = root.querySelector('.catalog-lightbox');
  if (photo && lightbox?.showModal) {
    photo.setAttribute('aria-haspopup', 'dialog');
    listen(photo, 'click', event => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      if (!lightbox.querySelector('img')) {
        const image = new Image();
        image.alt = photo.querySelector('img').alt || lightbox.getAttribute('aria-label');
        image.src = photo.href;
        lightbox.append(image);
      }
      lightbox.showModal();
    });
    listen(lightbox, 'click', event => {
      if (event.target === lightbox || event.target.matches('img')) lightbox.close();
    });
  }
  function rotateBanner(slider, swiper) {
    // Keep the four-second cycle in view only. Manual navigation stays responsive.
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'ss-motion ss-rotation';
    slider.append(toggle);
    let inView = false, paused = false, timer;
    dispose.push(() => { clearTimeout(timer); toggle.remove(); });
    const schedule = () => {
      if (controller.signal.aborted) return;
      clearTimeout(timer);
      toggle.hidden = motion.matches;
      toggle.textContent = paused ? '▶' : 'Ⅱ';
      toggle.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
      if (motion.matches || !inView || document.hidden || paused ||
          slider.matches(':focus-within') && document.activeElement !== toggle) return;
      timer = setTimeout(() => swiper.slideNext(), 4000);
    };
    listen(toggle, 'click', () => {
      paused = !paused;
      schedule();
    });
    observe(([entry]) => {
      inView = entry.isIntersecting;
      schedule();
    }, {threshold:.15}).observe(slider);
    swiper.on('slideChange',schedule);
    listen(slider, 'focusin',schedule);
    listen(slider, 'focusout',()=>requestAnimationFrame(schedule));
    listen(document, 'visibilitychange',schedule);
    listen(motion, 'change',schedule);
    schedule();
  }
  root.querySelectorAll('[data-slider]').forEach(slider => {
    const kind = slider.dataset.slider;
    slider.tabIndex = 0;
    const controls = slider.querySelector('.ss-controls');
    const multiple = slider.querySelectorAll('.swiper-slide').length > 1;
    const cards = kind === 'ingredients' || kind === 'updates';
    const speed = kind === 'science' ? 300 : kind === 'banner' ? 950 : 650;
    const options = {
      modules: [A11y, Navigation, Pagination, EffectFade],
      slidesPerView: 1, watchOverflow: true, rewind: true,
      speed: motion.matches ? 0 : speed,
      keyboard: { enabled: false },
      a11y: {enabled:true},
      grabCursor: multiple,
      // WebKit drops the link click if Swiper cancels the first touch pointerdown.
      touchStartPreventDefault: false,
      navigation: controls?.querySelector('[data-next]') ? {prevEl: controls.querySelector('[data-prev]'), nextEl: controls.querySelector('[data-next]')} : false,
      pagination: controls?.querySelector('.ss-dots') ? {el: controls.querySelector('.ss-dots'), clickable: true} : false,
      on: {
        'sliderFirstMove slideChange'() {
          slider.querySelectorAll('details[open]').forEach(node => { node.open = false; });
        }
      }
    };
    if (cards) {
      const news = kind === 'updates';
      // On touch devices Swiper otherwise consumes taps on the native disclosure.
      if (!news) options.noSwipingSelector = '.badge-overflow';
      if (slider.closest('.tech-detail')) options.centerInsufficientSlides = true;
      options.spaceBetween = news ? 16 : slider.closest('.tech-detail') ? 8 : 12;
      options.slidesPerView = 'auto';
      options.breakpoints = {
        610: { slidesPerView: 2, spaceBetween: 16 },
        950: { slidesPerView: 3, spaceBetween: 20 },
        1210: { slidesPerView: news ? 3 : 4, spaceBetween: news ? 32 : 20 }
      };
    } else if (kind === 'science' && slider.closest('.tech-index')) {
      options.spaceBetween = 32;
      options.autoHeight = true;
      options.breakpoints = {961: {spaceBetween:0, autoHeight:false}};
    } else if (kind === 'banner') {
      options.effect = 'fade';
      options.fadeEffect = {crossFade: true};
    }
    // Prevent native image/link dragging from taking over mouse swipes.
    if (multiple) listen(slider, 'dragstart', event => event.preventDefault());
    const swiper = new Swiper(slider,options);
    dispose.push(() => swiper.destroy(true,true));
    if (kind === 'updates' && multiple) {
      // Keep three adjacent destinations visible, even when phones show only one story.
      const showPages = () => {
        const dots = swiper.pagination.bullets;
        const first = Math.max(0, Math.min(swiper.snapIndex - 1, dots.length - 3));
        dots.forEach((dot, index) => {
          dot.hidden = index < first || index >= first + 3;
        });
      };
      showPages();
      swiper.on('paginationUpdate', showPages);
    }
    if (kind === 'banner' && multiple && 'IntersectionObserver' in window) rotateBanner(slider,swiper);
    // Keep offscreen links out of the keyboard sequence, particularly in a fading banner.
    const visible = () => {
      if (swiper.destroyed) return;
      const bounds = slider.getBoundingClientRect();
      swiper.slides.forEach((slide, i) => {
        const rect = slide.getBoundingClientRect();
        const inView = kind === 'banner' ? i === swiper.activeIndex :
          rect.left >= bounds.left - 1 && rect.right <= bounds.right + 1;
        slide.inert = !inView;
      });
    };
    visible();
    swiper.on('transitionEnd resize update', () => requestAnimationFrame(visible));
    listen(slider, 'keydown', e => {
      if (!['ArrowLeft','ArrowRight'].includes(e.key) || swiper.isLocked) return;
      e.preventDefault();
      if (e.target.closest('.swiper-slide')) slider.focus({preventScroll:true});
      if (e.key === 'ArrowLeft') swiper.slidePrev();
      else swiper.slideNext();
    });
    listen(motion, 'change', () => { swiper.params.speed = motion.matches ? 0 : speed; });
  });

  // Science posts share a slider. Accept links from another page, history or a repeat click.
  function showTechnology() {
    if (controller.signal.aborted || !location.hash.startsWith('#science-')) return;
    const slide = [...root.querySelectorAll('[data-science]')].find(el => '#science-' + el.dataset.science === location.hash);
    const slider = slide?.closest('[data-slider]') || root.querySelector('#science [data-slider]');
    if (!slider) return;
    if (slide && slider.swiper) slider.swiper.slideTo(slider.swiper.slides.indexOf(slide));
    slider.scrollIntoView({block:'start'});
  }
  listen(window, 'hashchange', showTechnology);
  listen(document, 'click', event => {
    const link = event.target.closest('.ss-nav a[href]');
    if (link && link.href === location.href && !event.defaultPrevented) showTechnology();
  });
  if (location.hash.startsWith('#science-')) document.fonts.ready.then(showTechnology);

  root.querySelectorAll('.ss-faq details').forEach(node => {
    listen(node, 'toggle', () => {
      if (!node.open) return;
      node.closest('.ss-faq').querySelectorAll('details[open]').forEach(other => {
        if (node !== other) other.open = false;
      });
      if (!motion.matches) node.lastElementChild.animate([{ opacity:0,transform:'translateY(-6px)' },{ opacity:1,transform:'none' }],{duration:260});
    });
  });
  root.querySelectorAll('[data-youtube]').forEach(btn => {
    listen(btn, 'click', () => {
      const youtube = btn.dataset.youtube;
      const player = document.createElement(youtube ? 'iframe' : 'video');
      if (youtube) {
        player.allow = 'autoplay; fullscreen; picture-in-picture';
        player.title = btn.getAttribute('aria-label');
        player.src = 'https://www.youtube-nocookie.com/embed/' + youtube + '?autoplay=1';
      } else {
        player.controls = true;
        player.src = btn.dataset.video;
        player.autoplay = true;
        player.playsInline = true;
      }
      btn.parentElement.replaceChildren(player);
      player.focus();
    });
  });
  root.querySelectorAll('video[data-background]').forEach(video => {
    const button = video.nextElementSibling;
    button.hidden = false;
    let manualPause = false;
    let onscreen = false;
    video.muted = true;
    dispose.push(() => video.pause());
    const sync = () => {
      video.classList.toggle('paused', video.paused);
      button.textContent = video.paused ? '▶' : 'Ⅱ';
      button.setAttribute('aria-label', video.paused ? 'Play video' : 'Pause video');
    };
    const play = () => {
      if (!video.src) video.src = video.dataset.src;
      video.play().catch(sync);
    };
    listen(video, 'playing', () => video.classList.add('ready'));
    listen(video, 'play', sync);
    listen(video, 'pause', sync);
    listen(button, 'click', () => {
      manualPause = !video.paused;
      if (manualPause) video.pause(); else play();
    });
    const resume = () => {
      if (motion.matches || !onscreen || document.hidden || manualPause) video.pause();
      else play();
    };
    listen(motion, 'change', resume);
    listen(document, 'visibilitychange', resume);
    listen(video, 'error', () => {
      video.classList.remove('ready');
      button.hidden = true;
    });
    sync();
    if ('IntersectionObserver' in window) {
      observe(([entry]) => {
        onscreen = entry.isIntersecting;
        resume();
      }).observe(video);
    }
  });

  if (!('IntersectionObserver' in window)) return cleanup;

  // Keep all content visible without JS. Only animate items as they enter the viewport.
  const running = new Set();
  function play(target, props) {
    const tween = gsap.to(target, {
      ...props,
      onComplete() { running.delete(this); },
    });
    running.add(tween);
  }
  const finish = () => running.forEach(tween => tween.progress(1));
  dispose.push(finish);
  function appear(node, delay, media) {
    play(node, {
      startAt: { opacity: 0, ...(media ? {scale: .975} : {y: 23}) },
      opacity: 1, ...(media ? {scale: 1} : {y: 0}),
      duration: media ? .98 : .765, delay: delay / 1000, ease: entrance,
      immediateRender: true, clearProps: 'opacity,transform',
    });
  }
  function count(node) {
    const text = node.textContent.trim();
    if (!/^\d+$/.test(text) || !Number(text)) return;
    const counter = { value: 0 };
    play(counter, {
      value: Number(text), duration: 1.2, ease: 'power3.out',
      onUpdate() { node.textContent = Math.round(counter.value); },
    });
  }
  const reveal = observe(entries => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      const node = entry.target;
      reveal.unobserve(node);
      if (motion.matches) continue;
      const group = node.matches('.ss-hero .ss-overlay,.ss-heading,.ss-honours,.ss-logos,.ss-events-grid,.ss-stat-grid,.ss-impact');
      const parts = group ? [...node.children] : [node];
      parts.forEach((part,i) => appear(part,i*(node.closest('.ss-hero') ? 115 : 75),part.matches('.ss-player,.ss-awards-media')));
      node.querySelectorAll('[data-count]').forEach(count);
    }
  }, {threshold:.06});
  root.querySelectorAll('.ss-hero .ss-overlay,.ss-heading,.ss-honours,.ss-stat-grid,.ss-awards-media,.ss-player,.ss-logos,.ss-events-grid,.ss-impact,.ss-faq-grid,.ss-contact .ss-overlay,.ss-ingredients .ingredient-card,.ss-updates article>a,.catalog-hero .ss-wrap,.catalog-summary-copy,.catalog-copy,.catalog-facts .ss-wrap,.catalog-prizes article,.tech-grid article,.tech-intro-copy,.tech-strengths li,.tech-strengths picture').forEach(el => reveal.observe(el));

  const news = root.querySelector('#latest .news-body');
  if (news) listen(news, 'ssup:news-updated', () => {
    news.querySelectorAll('.news-story > a').forEach(el => reveal.observe(el));
  });
  root.querySelectorAll('.team-copy,.history-intro,.history-track li,.team-banner span').forEach(el => reveal.observe(el));
  listen(motion, 'change', () => {
    if (motion.matches) finish();
  });

  return cleanup;
}

const dispose = mountSSUPPage(document);
window.addEventListener('pagehide', event => {
  // Retain observers for the browser back/forward cache.
  if (!event.persisted) dispose();
});
