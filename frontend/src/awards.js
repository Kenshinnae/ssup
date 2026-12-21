import Swiper from 'swiper';
import { A11y } from 'swiper/modules';

// All awards are visible in the grid. Only phones need a swipe track.
export function mountAwards(rail, {mobile, listen, motion, dispose}) {
  const grid = rail.querySelector('.catalog-prizes');
  const slides = [...grid.children];
  let slider;
  let index = 0;

  function layout() {
    if (slider) {
      index = slider.activeIndex;
      slider.destroy(true, true);
      grid.removeAttribute('aria-live');
      slides.forEach(slide => {
        slide.removeAttribute('role');
        slide.removeAttribute('aria-label');
      });
      slider = null;
    }
    const swipe = mobile.matches;
    rail.classList.toggle('swiper', swipe);
    grid.classList.toggle('swiper-wrapper', swipe);
    slides.forEach(slide => slide.classList.toggle('swiper-slide', swipe));
    if (!swipe) {
      rail.removeAttribute('tabindex');
      return;
    }
    rail.tabIndex = 0;
    slider = new Swiper(rail, {
      modules: [A11y],
      initialSlide: index, slidesPerView: 'auto', spaceBetween: 24, centeredSlides: true,
      grabCursor: true, speed: motion.matches ? 0 : 480, slideToClickedSlide: true,
    });
  }
  listen(rail, 'keydown', event => {
    if (!slider || !['ArrowLeft','ArrowRight'].includes(event.key)) return;
    event.preventDefault();
    if (event.key === 'ArrowLeft') slider.slidePrev();
    else slider.slideNext();
  });
  listen(mobile, 'change', layout);
  listen(motion, 'change', () => {
    if (slider) slider.params.speed = motion.matches ? 0 : 480;
  });
  dispose.push(() => slider?.destroy(true, true));
  layout();
}
