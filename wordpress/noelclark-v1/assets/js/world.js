gsap.registerPlugin(ScrollTrigger);

/* Hero title belongs to the interim presentation sequence only. */
if (!document.body.classList.contains("presentation-active")) {
  /* Two Doors homepage entrance — no Flag hero animation. */
} else {
  console.log("NoelClark.com initialized");

  const heroTitle = document.querySelector(".hero-title");

  if (heroTitle) {
    gsap.set(heroTitle, {
      opacity: 1,
      y: 0,
    });
  }
}
