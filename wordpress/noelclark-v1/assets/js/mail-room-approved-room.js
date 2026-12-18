/**
 * Mail Room concealed-support stage.
 * One composition transform registers the active room plate, its scenery
 * opening, and the desk contact line. Envelopes stand on the desk.
 * Composition follows viewport size and aspect ratio, not device model.
 */
(function () {
  "use strict";

  var stage = document.querySelector(".mail-room-stage");
  var plate = document.querySelector(".mail-room-stage__plate");
  var frame = document.querySelector(".mail-room-stage__frame");
  var plane = document.querySelector(".mail-room-stage__plane");
  var chrome = document.querySelector(".mail-room-stage__chrome");
  var letters = document.querySelector(".mail-room-stage__letters");
  var scenery = document.querySelector(".mail-room-stage__scenery");
  if (!stage || !plate || !frame || !plane) {
    return;
  }

  plate.addEventListener("error", function () {
    stage.classList.add("mail-room-stage--art-failed");
  });

  var compositions = {
    landscape: {
      src: plate.getAttribute("data-room-landscape") || plate.getAttribute("src"),
      w: 1750,
      h: 899,
      scene: { left: 38.4, top: 0, width: 61.7, height: 70.1 },
      contact: 0.948,
      light: 0.167,
    },
    tablet: {
      src: plate.getAttribute("data-room-tablet"),
      w: 1161,
      h: 1355,
      scene: { left: 47.4, top: 16.6, width: 52.8, height: 55.8 },
      contact: 0.928,
      light: 0.307,
    },
    mobile: {
      src: plate.getAttribute("data-room-mobile"),
      w: 919,
      h: 1711,
      scene: { left: 53.7, top: 17.6, width: 46.5, height: 49.1 },
      contact: 0.905,
      light: 0.278,
    },
  };

  function chooseComposition(width, height) {
    var aspect = width / Math.max(height, 1);
    if (aspect >= 1.15) {
      return "landscape";
    }
    if (width >= 700) {
      return "tablet";
    }
    return "mobile";
  }

  function bandHeight() {
    return chrome ? chrome.getBoundingClientRect().height || 0 : 0;
  }

  function applyPlate(name) {
    var art = compositions[name];
    if (!art || !art.src) {
      return art;
    }
    if (plate.getAttribute("src") !== art.src) {
      plate.setAttribute("src", art.src);
    }
    plate.setAttribute("width", String(art.w));
    plate.setAttribute("height", String(art.h));
    stage.setAttribute("data-composition", name);
    if (scenery) {
      scenery.style.left = art.scene.left + "%";
      scenery.style.top = art.scene.top + "%";
      scenery.style.width = art.scene.width + "%";
      scenery.style.height = art.scene.height + "%";
    }
    return art;
  }

  function seatEnvelopes(planeH, contact) {
    if (!letters || !planeH) {
      return;
    }
    var rail = document.querySelector(".mail-envelope-rail");
    var shadowPad = 10;
    var contactY = planeH * contact;
    var bottom = planeH - contactY - shadowPad;
    letters.style.bottom = Math.max(0, bottom) + "px";
    if (rail) {
      rail.style.paddingBottom = shadowPad + "px";
    }
  }

  function fitStage() {
    if (frame.style.height) {
      frame.style.height = "";
      frame.style.minHeight = "";
    }
    var frameW = frame.clientWidth || window.innerWidth;
    var frameH = frame.clientHeight || window.innerHeight;
    var name = chooseComposition(frameW, window.innerHeight || frameH);
    var art = applyPlate(name);
    if (!art) {
      return;
    }

    var band = bandHeight();
    var widthPlaneH = art.h * (frameW / art.w);
    var fixtureTop = widthPlaneH * (art.light || 0.16);
    if (frameH - band - widthPlaneH + fixtureTop < 0) {
      var needed = Math.ceil(widthPlaneH + band);
      frame.style.height = needed + "px";
      frame.style.minHeight = needed + "px";
      frameH = frame.clientHeight || needed;
    }

    var roomH = Math.max(1, frameH - bandHeight());
    var scale = roomH / art.h;
    var planeW = art.w * scale;
    var planeH = art.h * scale;
    if (planeW < frameW) {
      scale = frameW / art.w;
      planeW = art.w * scale;
      planeH = art.h * scale;
    }

    plane.style.position = "absolute";
    plane.style.width = planeW + "px";
    plane.style.height = planeH + "px";
    plane.style.left = "0px";
    plane.style.top = roomH - planeH + "px";
    plane.style.minHeight = "0";
    frame.style.setProperty("--mail-room-crop-right", Math.max(0, planeW - frameW) + "px");
    seatEnvelopes(planeH, art.contact);
  }

  var rail = document.querySelector(".mail-envelope-rail");
  var userBrowsed = false;
  if (rail) {
    rail.addEventListener("pointerdown", function () { userBrowsed = true; });
    rail.addEventListener("wheel", function () { userBrowsed = true; }, { passive: true });
    rail.addEventListener("keydown", function () { userBrowsed = true; });
  }
  var prevNav = document.getElementById("mail-envelope-prev");
  var nextNav = document.getElementById("mail-envelope-next");
  if (prevNav) prevNav.addEventListener("click", function () { userBrowsed = true; });
  if (nextNav) nextNav.addEventListener("click", function () { userBrowsed = true; });

  function resetRailIfIdle() {
    if (!userBrowsed && rail) {
      rail.scrollLeft = 0;
    }
  }

  fitStage();
  resetRailIfIdle();
  window.addEventListener("resize", fitStage);
  window.addEventListener("orientationchange", fitStage);
  if (plate.complete) {
    fitStage();
  } else {
    plate.addEventListener("load", fitStage);
  }
  window.setTimeout(resetRailIfIdle, 0);
  window.setTimeout(resetRailIfIdle, 250);
  if (rail && window.MutationObserver) {
    new MutationObserver(resetRailIfIdle).observe(rail, { childList: true });
  }
  if (chrome && window.ResizeObserver) {
    new ResizeObserver(fitStage).observe(chrome);
  }
})();
