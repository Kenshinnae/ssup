export function revealTab(link, behavior = 'instant') {
    const strip = link.parentElement;
    if (strip.scrollWidth > strip.clientWidth) {
        strip.scrollTo({left: link.offsetLeft + (link.offsetWidth - strip.clientWidth) / 2, behavior});
    }
}
