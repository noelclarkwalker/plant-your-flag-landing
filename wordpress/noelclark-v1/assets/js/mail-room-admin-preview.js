/**
 * Admin-only Mail Room public-presentation preview.
 *
 * Envelope: public contemporary envelope CSS class contract + FNV pickStable
 * identity matching mail-room.js (id+":env" / id+":stamp").
 * Opened letter: approved .mr-letter.contemporary markup/CSS from
 * mail-room-approved-letters.css (approved contemporary headings + body fonts).
 * Does not publish. Does not add artifacts to public feeds.
 */
(function () {
  "use strict";

  var C_VARIANTS = ["c1", "c2", "c3", "c4"];
  var CONTEMP_STAMPS = [
    "images/mail-room/stamps/contemporary/skyline.webp",
    "images/mail-room/stamps/contemporary/moon.webp",
    "images/mail-room/stamps/contemporary/earth.webp",
    "images/mail-room/stamps/contemporary/mountain.webp",
  ];

  function config() {
    return window.noelclarkV1MailRoomAdminPreview || {};
  }

  function escapeHtml(value) {
    return String(value == null ? "" : value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function assetUrl(relPath) {
    var base = String(config().assetBase || "").replace(/\/?$/, "/");
    return base + String(relPath || "").replace(/^\//, "");
  }

  /* Identical to mail-room.js hashId / pickStable. */
  function hashId(str) {
    var h = 2166136261;
    for (var i = 0; i < String(str).length; i++) {
      h ^= String(str).charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return h >>> 0;
  }

  function pickStable(list, id) {
    if (!list || !list.length) {
      return null;
    }
    return list[hashId(String(id)) % list.length];
  }

  function contemporaryTreatment(artifactId) {
    var id = String(artifactId || "");
    var variant = pickStable(C_VARIANTS, id + ":env") || "c3";
    /* Dec 16, 2026: retired C1 Caveat maps to the existing C3 Playfair treatment. */
    if (variant === "c1") {
      variant = "c3";
    }
    return {
      variant: variant,
      stamp: pickStable(CONTEMP_STAMPS, id + ":stamp"),
      cancel: true,
      cancelCircle: pickStable([true, false], id + ":cc"),
    };
  }

  function displaySender(from) {
    return String(from || "").toLocaleUpperCase("en-US");
  }

  function displayRecipient(to) {
    return String(to || "").toLocaleUpperCase("en-US");
  }

  function nameWithArrow(displayName) {
    var parts = String(displayName || "")
      .trim()
      .split(/\s+/)
      .filter(Boolean);
    if (!parts.length) {
      return '<span class="name-end"><span class="arrow" aria-hidden="true">→</span></span>';
    }
    var last = parts.pop();
    var lead = parts.join(" ");
    return (
      (lead ? escapeHtml(lead) + " " : "") +
      '<span class="name-end">' +
      escapeHtml(last) +
      ' <span class="arrow" aria-hidden="true">→</span></span>'
    );
  }

  function formatDateLine(date) {
    var value = String(date || "").trim();
    return value
      ? value.toLocaleUpperCase("en-US")
      : "UNDATED";
  }

  function transcriptionToHtml(text) {
    return String(text || "")
      .trim()
      .split(/\n\s*\n/)
      .map(function (paragraph) {
        return (
          "<p>" +
          escapeHtml(paragraph.trim()).replace(/\n/g, "<br />") +
          "</p>"
        );
      })
      .join("");
  }

  function renderEnvelope(artifact) {
    var treatment = contemporaryTreatment(artifact.id);
    var from = displaySender(artifact.from);
    var to = displayRecipient(artifact.to);
    var classes = [
      "mail-envelope",
      "mail-envelope--v4",
      "mail-envelope--c",
      "mail-envelope--" + treatment.variant,
    ];
    var fromHtml = from
      ? '<p class="mail-envelope__from">' + escapeHtml(from) + "</p>"
      : "";
    var toHtml = to
      ? '<p class="mail-envelope__to">' + escapeHtml(to) + "</p>"
      : '<p class="mail-envelope__to">Correspondence</p>';
    var postageHtml = "";
    if (treatment.stamp) {
      postageHtml =
        '<span class="mail-envelope__postage" aria-hidden="true">' +
        '<img class="mail-envelope__stamp" src="' +
        escapeHtml(assetUrl(treatment.stamp)) +
        '" alt="">';
      if (treatment.cancel) {
        postageHtml +=
          '<img class="mail-envelope__cancel" src="' +
          escapeHtml(assetUrl("images/mail-room/shared/cancel-waves.svg")) +
          '" alt="">';
        if (treatment.cancelCircle) {
          postageHtml +=
            '<img class="mail-envelope__cancel mail-envelope__cancel--circle" src="' +
            escapeHtml(assetUrl("images/mail-room/shared/cancel-circle.svg")) +
            '" alt="">';
        }
      }
      postageHtml += "</span>";
    }
    return (
      '<article class="' +
      classes.join(" ") +
      '" aria-label="' +
      escapeHtml(
        "Preview correspondence from " +
          (artifact.from || "") +
          " to " +
          (artifact.to || "")
      ) +
      '">' +
      '<div class="mail-envelope__face">' +
      fromHtml +
      toHtml +
      postageHtml +
      "</div></article>"
    );
  }

  function renderLetter(artifact) {
    // Approved public contemporary letter: .mr-letter.contemporary
    // (approved stationery + heading/body fonts). No internal draft title.
    var from = displaySender(artifact.from);
    var to = displayRecipient(artifact.to || "Name Withheld");
    var dateLine = formatDateLine(artifact.date);
    var bodyInner = transcriptionToHtml(artifact.transcription || "");

    return (
      '<div class="mail-reading nc-mr-pub__public-letter">' +
      '<article class="mr-letter contemporary" aria-label="Opened letter preview">' +
      '<div class="top">' +
      '<button type="button" class="back" tabindex="-1" disabled aria-disabled="true">' +
      "← THE MAIL ROOM</button>" +
      "</div>" +
      '<header class="identity mail-reading__identity" data-readonly="true">' +
      "<h1>" +
      nameWithArrow(from) +
      "</h1>" +
      "<h2>" +
      escapeHtml(to) +
      "</h2>" +
      '<div class="meta"><span>' +
      escapeHtml(dateLine) +
      "</span><i></i></div>" +
      "</header>" +
      '<section class="body">' +
      bodyInner +
      "</section>" +
      "</article></div>"
    );
  }

  function readLiveArtifact(root, artifact) {
    if (!artifact || typeof artifact !== "object") {
      return null;
    }
    var next = {};
    var key;
    for (key in artifact) {
      if (Object.prototype.hasOwnProperty.call(artifact, key)) {
        next[key] = artifact[key];
      }
    }
    var body = document.getElementById("nc-mr-pub-body");
    if (body) {
      next.transcription = String(body.value || "");
    }
    // Prefer public-safe recipient field when present; never read FEYO private labels.
    var recipientField = document.getElementById("nc-mr-pub-recipient");
    if (recipientField && String(recipientField.value || "").trim() !== "") {
      next.to = String(recipientField.value || "").trim();
    }
    return next;
  }

  function mount() {
    var root = document.getElementById("nc-mr-pub-public-preview");
    if (!root) {
      return;
    }
    var raw = root.getAttribute("data-preview-artifact");
    var artifact = null;
    try {
      artifact = raw ? JSON.parse(raw) : null;
    } catch (err) {
      artifact = null;
    }
    var envelopeMount = document.getElementById("nc-mr-pub-preview-envelope");
    var letterMount = document.getElementById("nc-mr-pub-preview-letter");
    if (!artifact || !artifact.id) {
      if (envelopeMount) {
        envelopeMount.innerHTML =
          '<p class="nc-mr-pub__preview-note">Public version is not prepared yet.</p>';
      }
      return;
    }
    var live = readLiveArtifact(root, artifact) || artifact;
    if (envelopeMount) {
      envelopeMount.innerHTML = renderEnvelope(live);
    }
    if (letterMount) {
      letterMount.innerHTML = renderLetter(live);
    }

    var body = document.getElementById("nc-mr-pub-body");
    if (body && !body.getAttribute("data-nc-mr-preview-bound")) {
      body.setAttribute("data-nc-mr-preview-bound", "1");
      body.addEventListener("input", mount);
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", mount);
  } else {
    mount();
  }
})();
