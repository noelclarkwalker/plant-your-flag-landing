/**
 * Feature 01 — Arrival
 *
 * Circular invitation click begins platform surrender.
 * Approved idle continuation begins Crossing after two Story Ring breath cycles.
 * Manifesto remains hidden until the dissolve sequence starts.
 * The bridge sentence never disappears.
 */
document.addEventListener("DOMContentLoaded", () => {
  const presentationActive = document.body.classList.contains("presentation-active");

  /* #home-doors marks the top of the homepage doors experience (hero + doors). */
  const homepageDestination =
    document.getElementById("home-doors") || document.querySelector("#scene-03");

  /*
   * Default Two Doors entrance: do not run Flag → social → manifesto choreography.
   * Still wire Home / replay helpers so interior and footer controls keep working.
   */
  if (!presentationActive) {
    document.body.classList.add("homepage-entered");

    document.querySelectorAll("[data-home-replay]").forEach((link) => {
      link.addEventListener("click", (event) => {
        event.preventDefault();
        try {
          localStorage.removeItem("noelclark-v1-homepage-entered");
        } catch {
          /* ignore */
        }
        try {
          sessionStorage.removeItem("noelclark-v1-homepage-entered");
        } catch {
          /* ignore */
        }
        window.location.assign(link.getAttribute("href") || "/?replay=1");
      });
    });

    const homeHeaderBrand = document.querySelector(".home-header__brand");
    if (homeHeaderBrand && homepageDestination) {
      homeHeaderBrand.addEventListener("click", (event) => {
        const href = homeHeaderBrand.getAttribute("href") || "";
        if (href.charAt(0) === "#") {
          event.preventDefault();
          homepageDestination.scrollIntoView({ behavior: "auto", block: "start" });
        }
      });
    }

    return;
  }

  const experienceBridge = document.querySelector("#scene-02 .experience-bridge");
  const continuousSurface = document.querySelector("#scene-02 .continuous-surface");
  const storyRing = document.querySelector("#scene-02 .story-ring");
  const socialPost = document.querySelector("#scene-02 .social-post");
  const ringLight = document.querySelector("#scene-02 .ring-light");
  const manifestoDeclaration = document.querySelector(
    "#scene-02 .cinema-manifesto__declaration",
  );

  const photoChrome = document.querySelector("#scene-02 .social-chrome--photo");
  const ringChrome = document.querySelector("#scene-02 .social-chrome--ring");
  const likeChrome = document.querySelector("#scene-02 .social-chrome--like");
  const likeCountChrome = document.querySelector("#scene-02 .social-chrome--like-count");
  const saveChrome = document.querySelector("#scene-02 .social-chrome--save");
  const saveCountChrome = document.querySelector("#scene-02 .social-chrome--save-count");
  const handleChrome = document.querySelector("#scene-02 .social-chrome--handle");
  const purposeLine = document.querySelector(
    "#scene-02 .manifesto-line--purpose",
  );
  const portalSignature = document.querySelector("#scene-02 .portal-signature");
  const monogramControl = document.querySelector(
    "#scene-02 .portal-signature__control",
  );

  if (
    !experienceBridge ||
    !continuousSurface ||
    !storyRing ||
    !socialPost ||
    !ringLight ||
    !photoChrome ||
    !manifestoDeclaration
  ) {
    return;
  }

  const HOMEPAGE_ENTERED_STORAGE_KEY = "noelclark-v1-homepage-entered";

  function isDoorsHash() {
    return location.hash === "#home-doors" || location.hash === "#scene-03";
  }

  const BREATH_HALF_MS = 1500;
  const BREATH_CYCLE_MS = BREATH_HALF_MS * 2;
  const IDLE_BREATH_CYCLES = 2;
  const DISSOLVE_DURATION_S = 4.4;
  const MANIFESTO_REVEAL_AT = 0.52;

  let dissolveTimeline = null;
  let autoOpenTimer = null;
  let idleScrollSettleTimer = null;
  let transitionStarted = false;
  let manifestoRevealed = false;
  let signatureRevealed = false;
  let handoffReleaseBound = false;
  let compositionSettleMaxPx = null;
  let compositionFrozen = false;

  const portalStillnessConfig = {
    /** Time after declaration + monogram are in view before stillness begins (ms). */
    settleDelayMs: 900,
    /** Engineering default — adjust via PortalStillness.setConfig({ stillnessHoldMs: N }). */
    stillnessHoldMs: 3500,
    purposeLineIntersection: 0.55,
    monogramIntersection: 0.35,
  };
  let portalStillnessActive = false;
  let shot001Complete = false;
  let portalSettleTimer = null;
  let portalHoldTimer = null;
  let purposeLineVisible = false;
  let monogramVisible = false;
  let homepageHandoffComplete = false;

  const bridgeSentence = socialPost.querySelector(".bridge-sentence");
  const writingContinuum = document.querySelector("#scene-02 .writing-continuum");

  function prefersReducedMotion() {
    return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  }

  function clamp01(value) {
    return Math.min(1, Math.max(0, value));
  }

  function segmentOpacity(progress, start, end) {
    if (progress <= start) {
      return 1;
    }

    if (progress >= end) {
      return 0;
    }

    return 1 - (progress - start) / (end - start);
  }

  function setChromeOpacity(element, opacity) {
    if (!element) {
      return;
    }

    element.style.setProperty("--chrome-opacity", String(opacity));

    if (opacity <= 0.02) {
      element.classList.add("social-chrome--hidden");
    } else {
      element.classList.remove("social-chrome--hidden");
    }
  }

  function captureSpatialHandoff() {
    if (!bridgeSentence) {
      return;
    }

    document.dispatchEvent(new CustomEvent("pyf:prepare-crossing"));

    const postRect = socialPost.getBoundingClientRect();
    const bridgeRect = bridgeSentence.getBoundingClientRect();
    const headerBlock = bridgeRect.top - postRect.top;

    if (headerBlock > 0) {
      socialPost.style.setProperty("--handoff-header-block", `${headerBlock}px`);
    }

    const footerLayoutHeight =
      postRect.bottom -
      bridgeRect.bottom -
      parseFloat(getComputedStyle(socialPost).paddingBottom);

    if (footerLayoutHeight > 0) {
      manifestoDeclaration.style.setProperty(
        "--manifesto-lift",
        `${footerLayoutHeight}px`,
      );
    }

    compositionSettleMaxPx = measureCompositionSettleTargetPx();
  }

  function measureCompositionSettleTargetPx() {
    const navBottom =
      document.querySelector(".site-nav")?.getBoundingClientRect().bottom ?? 0;
    const topInset =
      navBottom + Math.max(32, Math.round(window.innerHeight * 0.06));
    const bridgeTop = bridgeSentence.getBoundingClientRect().top;

    return Math.max(0, Math.round(bridgeTop - topInset));
  }

  function easeSettleSegment(value) {
    const t = clamp01(value);

    return t * t * (3 - 2 * t);
  }

  function getCompositionSettleMaxPx() {
    if (!manifestoRevealed) {
      return 0;
    }

    if (compositionSettleMaxPx !== null) {
      return compositionSettleMaxPx;
    }

    return measureCompositionSettleTargetPx();
  }

  function applyCompositionSettle(progress) {
    if (compositionFrozen || !writingContinuum) {
      return;
    }

    if (clamp01(progress) < MANIFESTO_REVEAL_AT) {
      writingContinuum.style.setProperty("--text-composition-settle", "0px");
      return;
    }

    const segment =
      (clamp01(progress) - MANIFESTO_REVEAL_AT) / (1 - MANIFESTO_REVEAL_AT);
    const offset = Math.round(getCompositionSettleMaxPx() * easeSettleSegment(segment));

    writingContinuum.style.setProperty(
      "--text-composition-settle",
      `-${offset}px`,
    );
  }

  function getAffectedCompositionBottom() {
    if (!writingContinuum) {
      return Infinity;
    }

    let maxBottom = -Infinity;
    let afterSocialPost = false;

    for (const child of writingContinuum.children) {
      if (child === socialPost) {
        afterSocialPost = true;
        continue;
      }

      if (!afterSocialPost) {
        continue;
      }

      if (getComputedStyle(child).display === "none") {
        continue;
      }

      maxBottom = Math.max(maxBottom, child.getBoundingClientRect().bottom);
    }

    return maxBottom === -Infinity ? 0 : maxBottom;
  }

  function releaseSpatialHandoff() {
    if (compositionFrozen || !socialPost.classList.contains("platform-surrendered")) {
      return;
    }

    const headerBlock = parseFloat(
      getComputedStyle(socialPost).getPropertyValue("--handoff-header-block"),
    );

    if (!headerBlock) {
      window.removeEventListener("scroll", releaseSpatialHandoff);
      handoffReleaseBound = false;
      return;
    }

    if (getAffectedCompositionBottom() <= 0) {
      socialPost.style.setProperty("--handoff-header-block", "0px");
      window.removeEventListener("scroll", releaseSpatialHandoff);
      handoffReleaseBound = false;
    }
  }

  function bindHandoffRelease() {
    if (handoffReleaseBound) {
      releaseSpatialHandoff();
      return;
    }

    handoffReleaseBound = true;
    window.addEventListener("scroll", releaseSpatialHandoff, { passive: true });
    releaseSpatialHandoff();
  }

  function isolateFooterChrome() {
    const footerChrome = [
      document.querySelector("#scene-02 .social-actions"),
      document.querySelector("#scene-02 .social-metrics"),
    ];

    footerChrome.forEach((element) => {
      if (!element) {
        return;
      }

      element.setAttribute("aria-hidden", "true");

      element
        .querySelectorAll("button, input, textarea, select, a[href], [tabindex]")
        .forEach((focusable) => {
          focusable.setAttribute("tabindex", "-1");
        });
    });
  }

  function revealManifesto() {
    if (manifestoRevealed) {
      return;
    }

    manifestoRevealed = true;
    manifestoDeclaration.classList.add("is-revealed");
    manifestoDeclaration.setAttribute("aria-hidden", "false");
    socialPost.classList.add("manifesto-active");
    isolateFooterChrome();
  }

  function applyManifestoReveal(progress) {
    if (clamp01(progress) >= MANIFESTO_REVEAL_AT) {
      revealManifesto();
    }
  }

  function applyPlatformSurrender(progress) {
    const p = clamp01(progress);

    setChromeOpacity(photoChrome, segmentOpacity(p, 0, 0.1));
    setChromeOpacity(ringChrome, segmentOpacity(p, 0, 0.1));
    setChromeOpacity(likeChrome, segmentOpacity(p, 0.08, 0.18));
    setChromeOpacity(likeCountChrome, segmentOpacity(p, 0.16, 0.26));
    setChromeOpacity(saveChrome, segmentOpacity(p, 0.4, 0.5));
    setChromeOpacity(saveCountChrome, segmentOpacity(p, 0.48, 0.58));
    setChromeOpacity(handleChrome, segmentOpacity(p, 0.56, 0.66));
    socialPost.style.setProperty(
      "--frame-presence",
      String(segmentOpacity(p, 0.62, 0.74)),
    );
    socialPost.style.setProperty(
      "--border-presence",
      String(segmentOpacity(p, 0.72, 0.84)),
    );
    socialPost.style.setProperty(
      "--platform-presence",
      String(segmentOpacity(p, 0.82, 0.94)),
    );

    applyManifestoReveal(p);
    applyCompositionSettle(p);
  }

  function freezeCompositionForPortal() {
    if (compositionFrozen) {
      return;
    }

    compositionFrozen = true;

    if (handoffReleaseBound) {
      window.removeEventListener("scroll", releaseSpatialHandoff);
      handoffReleaseBound = false;
    }
  }

  function settleRingMotion() {
    ringLight.classList.add("story-ring-settled");
    storyRing.getAnimations().forEach((animation) => animation.cancel());
    ringLight.getAnimations().forEach((animation) => animation.cancel());
  }

  function revealSignaturePermanent() {
    if (signatureRevealed || !portalSignature) {
      return;
    }

    signatureRevealed = true;
    portalSignature.classList.add("is-revealed");
    enableMonogramHandoff();
    updatePortalSettleTimer();
  }

  function finishPlatformSurrender() {
    applyPlatformSurrender(1);
    revealManifesto();
    socialPost.classList.add("platform-surrendered");
    applyCompositionSettle(1);
    settleRingMotion();
    bindHandoffRelease();

    if (typeof window.Feature01State?.requestManifestoEntry === "function") {
      window.Feature01State.requestManifestoEntry();
    }

    updatePortalSettleTimer();
  }

  function canBeginPortalStillness() {
    return (
      socialPost.classList.contains("platform-surrendered") &&
      signatureRevealed &&
      purposeLineVisible &&
      monogramVisible
    );
  }

  function updatePortalSettleTimer() {
    if (portalStillnessActive || shot001Complete) {
      return;
    }

    if (!canBeginPortalStillness()) {
      if (portalSettleTimer !== null) {
        clearTimeout(portalSettleTimer);
        portalSettleTimer = null;
      }

      return;
    }

    if (portalSettleTimer !== null) {
      return;
    }

    portalSettleTimer = setTimeout(() => {
      portalSettleTimer = null;

      if (canBeginPortalStillness()) {
        beginPortalStillness();
      }
    }, portalStillnessConfig.settleDelayMs);
  }

  function completeShot001Hold() {
    portalHoldTimer = null;
    shot001Complete = true;
  }

  function enableMonogramHandoff() {
    if (!monogramControl || homepageHandoffComplete) {
      return;
    }

    monogramControl.disabled = false;
    document.body.classList.add("monogram-actionable");
  }

  function persistHomepageEntered() {
    try {
      localStorage.setItem(HOMEPAGE_ENTERED_STORAGE_KEY, "1");
    } catch {
      /* localStorage unavailable or blocked */
    }

    try {
      sessionStorage.setItem(HOMEPAGE_ENTERED_STORAGE_KEY, "1");
    } catch {
      /* sessionStorage unavailable or blocked */
    }
  }

  function clearHomepageEntered() {
    try {
      localStorage.removeItem(HOMEPAGE_ENTERED_STORAGE_KEY);
    } catch {
      /* localStorage unavailable or blocked */
    }

    try {
      sessionStorage.removeItem(HOMEPAGE_ENTERED_STORAGE_KEY);
    } catch {
      /* sessionStorage unavailable or blocked */
    }
  }

  function readHomepageEntered() {
    try {
      if (localStorage.getItem(HOMEPAGE_ENTERED_STORAGE_KEY) === "1") {
        return true;
      }
    } catch {
      /* localStorage unavailable or blocked */
    }

    try {
      return sessionStorage.getItem(HOMEPAGE_ENTERED_STORAGE_KEY) === "1";
    } catch {
      return false;
    }
  }

  function documentScrollTop(element) {
    return element.getBoundingClientRect().top + window.scrollY;
  }

  function scrollToDoors(behavior) {
    if (!homepageDestination) {
      return;
    }

    const root = document.documentElement;
    const previousScrollBehavior = root.style.scrollBehavior;
    root.style.scrollBehavior = "auto";
    window.scrollTo({
      top: Math.max(0, documentScrollTop(homepageDestination)),
      behavior: behavior || "auto",
    });
    root.style.scrollBehavior = previousScrollBehavior;
  }

  function restoreEnteredHomepage() {
    homepageHandoffComplete = true;

    if (monogramControl) {
      monogramControl.disabled = true;
    }

    document.body.classList.add("homepage-entered");

    const root = document.documentElement;
    const alreadyPositioned =
      root.getAttribute("data-homepage-restore") === "complete";

    if (root.style.visibility === "hidden") {
      root.style.visibility = "";
    }

    if (!homepageDestination) {
      root.removeAttribute("data-homepage-restore");
      return;
    }

    // Early sync restore already jumped instantly before first paint.
    // Do not scroll again (would inherit smooth scroll-behavior).
    if (alreadyPositioned) {
      return;
    }

    scrollToDoors("auto");
    root.setAttribute("data-homepage-restore", "complete");
  }

  function enterHomepage(options) {
    options = options || {};

    if (!homepageDestination) {
      return;
    }

    if (homepageHandoffComplete && !options.forceScroll) {
      scrollToDoors("auto");
      return;
    }

    homepageHandoffComplete = true;

    if (monogramControl) {
      monogramControl.disabled = true;
    }

    document.body.classList.add("homepage-entered");
    document.body.classList.remove("presentation-active");

    if (options.persist !== false) {
      persistHomepageEntered();
    }

    if (options.replaceHash !== false && !isDoorsHash()) {
      try {
        history.replaceState(null, "", location.pathname + location.search + "#home-doors");
      } catch {
        /* history API unavailable */
      }
    }

    scrollToDoors("auto");
  }

  function performHomepageHandoff() {
    if (
      !monogramControl ||
      !homepageDestination ||
      monogramControl.disabled
    ) {
      return;
    }

    enterHomepage({ persist: true });
  }

  function initHomeHeaderBrand() {
    const homeHeaderBrand = document.querySelector(".home-header__brand");

    if (!homeHeaderBrand || !homepageDestination) {
      return;
    }

    homeHeaderBrand.addEventListener("click", (event) => {
      event.preventDefault();
      enterHomepage({ persist: true, forceScroll: true });
    });
  }

  function initPresentationReplay() {
    document.querySelectorAll("[data-home-replay]").forEach((link) => {
      link.addEventListener("click", (event) => {
        event.preventDefault();
        clearHomepageEntered();
        window.location.assign(link.getAttribute("href") || "/");
      });
    });
  }

  function initMonogramHandoff() {
    const enterSiteControl = document.querySelector(".site-nav__enter");

    if (enterSiteControl) {
      enterSiteControl.addEventListener("click", (event) => {
        event.preventDefault();
        enterHomepage({ persist: true });
      });
    }

    function isDoorsHref(href) {
      if (!href) {
        return false;
      }

      try {
        const url = new URL(href, location.href);
        return url.hash === "#home-doors" || url.hash === "#scene-03";
      } catch {
        return href === "#home-doors" || href === "#scene-03" || href.endsWith("#home-doors") || href.endsWith("#scene-03");
      }
    }

    function isSameDocumentDoorsLink(link) {
      const href = link.getAttribute("href");

      if (!isDoorsHref(href)) {
        return false;
      }

      try {
        const url = new URL(href, location.href);
        return (
          url.origin === location.origin &&
          url.pathname === location.pathname &&
          url.search === location.search
        );
      } catch {
        return href.charAt(0) === "#";
      }
    }

    document.querySelectorAll("a[href]").forEach((link) => {
      if (link.hasAttribute("data-home-replay") || !isSameDocumentDoorsLink(link)) {
        return;
      }

      link.addEventListener("click", (event) => {
        event.preventDefault();
        enterHomepage({ persist: true, forceScroll: true });
      });
    });

    if (!monogramControl || !homepageDestination) {
      return;
    }

    monogramControl.addEventListener("click", (event) => {
      event.preventDefault();
      performHomepageHandoff();
    });
  }

  function beginPortalStillness() {
    if (portalStillnessActive) {
      return;
    }

    portalStillnessActive = true;
    freezeCompositionForPortal();

    if (typeof window.Feature01State?.requestPortalEntry === "function") {
      window.Feature01State.requestPortalEntry();
    }

    document.body.classList.add("portal-stillness");
    enableMonogramHandoff();

    if (portalHoldTimer !== null) {
      clearTimeout(portalHoldTimer);
    }

    const holdMs = portalStillnessConfig.stillnessHoldMs;

    if (holdMs <= 0) {
      completeShot001Hold();
      return;
    }

    portalHoldTimer = setTimeout(completeShot001Hold, holdMs);
  }

  function initPortalStillnessWatch() {
    if (!purposeLine || !portalSignature) {
      return;
    }

    const purposeObserver = new IntersectionObserver(
      (entries) => {
        purposeLineVisible = entries.some((entry) => entry.isIntersecting);
        updatePortalSettleTimer();
      },
      { threshold: portalStillnessConfig.purposeLineIntersection },
    );

    const monogramObserver = new IntersectionObserver(
      (entries) => {
        monogramVisible = entries.some((entry) => entry.isIntersecting);
        updatePortalSettleTimer();
      },
      { threshold: portalStillnessConfig.monogramIntersection },
    );

    purposeObserver.observe(purposeLine);
    monogramObserver.observe(portalSignature);
  }

  function initSignatureReveal() {
    if (!purposeLine || !portalSignature) {
      return;
    }

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting && manifestoRevealed) {
            revealSignaturePermanent();
          }
        });
      },
      { threshold: 0.6 },
    );

    observer.observe(purposeLine);
  }

  function cancelAutoOpen() {
    if (autoOpenTimer !== null) {
      clearTimeout(autoOpenTimer);
      autoOpenTimer = null;
    }
  }

  function getAnimationElapsedMs(animation) {
    if (!animation || animation.currentTime == null) {
      return null;
    }

    const currentTime = animation.currentTime;

    if (typeof currentTime === "number") {
      return currentTime;
    }

    if (typeof currentTime === "object" && currentTime !== null && "value" in currentTime) {
      return Number(currentTime.value);
    }

    const parsed = Number(currentTime);
    return Number.isFinite(parsed) ? parsed : null;
  }

  function getIdleBreathDelayMs() {
    const animation = ringLight.getAnimations()[0];
    const twoCyclesMs = IDLE_BREATH_CYCLES * BREATH_CYCLE_MS;
    const elapsed = getAnimationElapsedMs(animation);

    if (elapsed === null) {
      return twoCyclesMs;
    }

    const timeAtFire = elapsed + twoCyclesMs;
    const positionAtFire = timeAtFire % BREATH_CYCLE_MS;
    const alignToExhaleEnd =
      positionAtFire === 0 ? 0 : BREATH_CYCLE_MS - positionAtFire;

    return twoCyclesMs + alignToExhaleEnd;
  }

  function scheduleAutoOpen() {
    if (transitionStarted) {
      cancelAutoOpen();
      return;
    }

    cancelAutoOpen();
    autoOpenTimer = setTimeout(() => {
      beginTransition();
    }, getIdleBreathDelayMs());
  }

  function maybeArmIdleContinuation() {
    if (
      transitionStarted ||
      autoOpenTimer !== null ||
      typeof window.Feature01State === "undefined"
    ) {
      return;
    }

    const state = window.Feature01State.getCurrentState?.();

    if (state === "staticSocialPost") {
      scheduleAutoOpen();
      return;
    }

    if (
      state === "borrowedLand" &&
      typeof window.Feature01State.reconcileForIdleContinuation === "function" &&
      window.Feature01State.reconcileForIdleContinuation()
    ) {
      scheduleAutoOpen();
    }
  }

  function initIdleContinuation() {
    if (
      typeof window.Feature01State === "undefined" ||
      typeof window.Feature01State.subscribeStaticSocialPostAuthority !== "function"
    ) {
      return;
    }

    window.Feature01State.subscribeStaticSocialPostAuthority(scheduleAutoOpen);
    maybeArmIdleContinuation();

    window.addEventListener(
      "scroll",
      () => {
        if (transitionStarted) {
          return;
        }

        if (idleScrollSettleTimer !== null) {
          clearTimeout(idleScrollSettleTimer);
        }

        idleScrollSettleTimer = setTimeout(() => {
          idleScrollSettleTimer = null;
          maybeArmIdleContinuation();
        }, 200);
      },
      { passive: true },
    );
  }

  function beginTransition({ force = false } = {}) {
    cancelAutoOpen();

    if (transitionStarted) {
      return;
    }

    transitionStarted = true;
    document.dispatchEvent(new CustomEvent("pyf:prepare-crossing"));

    if (
      typeof window.Feature01State === "undefined" ||
      typeof window.Feature01State.requestMemoryCrossingEntry !== "function"
    ) {
      transitionStarted = false;
      console.warn(
        "Feature 01: Feature01State unavailable; Memory Crossing entry aborted.",
      );
      return;
    }

    if (!window.Feature01State.requestMemoryCrossingEntry()) {
      transitionStarted = false;
      maybeArmIdleContinuation();
      console.warn(
        "Feature 01: Memory Crossing entry refused; Static Social Post is not authoritative.",
      );
      return;
    }

    document.body.classList.add("story-opening");
    captureSpatialHandoff();

    if (prefersReducedMotion()) {
      finishPlatformSurrender();
      revealSignaturePermanent();
      return;
    }

    if (typeof gsap === "undefined") {
      finishPlatformSurrender();
      return;
    }

    if (dissolveTimeline) {
      dissolveTimeline.kill();
    }

    const dissolveState = { progress: 0 };

    dissolveTimeline = gsap.to(dissolveState, {
      progress: 1,
      duration: DISSOLVE_DURATION_S,
      ease: "none",
      onUpdate: () => {
        applyPlatformSurrender(dissolveState.progress);
      },
      onComplete: finishPlatformSurrender,
    });
  }

  initMonogramHandoff();
  initHomeHeaderBrand();
  initPresentationReplay();

  window.PortalStillness = Object.freeze({
    getConfig() {
      return { ...portalStillnessConfig };
    },

    setConfig(partial) {
      if (!partial || typeof partial !== "object") {
        return;
      }

      Object.assign(portalStillnessConfig, partial);
    },

    isShot001Complete() {
      return shot001Complete;
    },
  });

  /*
   * Presentation/replay mode always runs the former sequence unless the visitor
   * has already completed handoff in this document (homepage-entered).
   * Doors-hash restore must not cancel an intentional ?replay=1 presentation.
   */
  const doorsIntent = isDoorsHash();
  const sessionRestored =
    document.body.classList.contains("homepage-entered") ||
    (!presentationActive && (readHomepageEntered() || doorsIntent));

  if (sessionRestored) {
    if (!presentationActive && doorsIntent && !readHomepageEntered()) {
      persistHomepageEntered();
    } else if (readHomepageEntered()) {
      persistHomepageEntered();
    }

    restoreEnteredHomepage();
    return;
  }

  storyRing.addEventListener("click", (event) => {
    event.preventDefault();
    beginTransition({ force: true });
  });

  window.beginArrivalTransition = beginTransition;

  initSignatureReveal();
  initIdleContinuation();
  initPortalStillnessWatch();
});
