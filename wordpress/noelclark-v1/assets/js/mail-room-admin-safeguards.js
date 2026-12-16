/**
 * Admin-only Mail Room editorial safeguards.
 *
 * Advisory identifying-detail scan and exact-version confirm fingerprint.
 * Does not redact, publish, or send identity data off the admin page.
 * Exact-version confirmation is never skipped if hashing fails.
 */
(function () {
  "use strict";

  var confirmBusy = false;

  function config() {
    return window.noelclarkV1MailRoomAdminSafeguards || {};
  }

  function $(id) {
    return document.getElementById(id);
  }

  function fieldValue(id, fallback) {
    var el = $(id);
    if (!el) {
      return fallback || "";
    }
    return String(el.value || "");
  }

  function currentFields() {
    var cfg = config();
    return {
      title: String(cfg.title || "").trim(),
      body: String(fieldValue("nc-mr-pub-body", cfg.body || "")).replace(/\r\n/g, "\n").replace(/\r/g, "\n"),
      recipient: String(fieldValue("nc-mr-pub-recipient", cfg.recipientInput || cfg.recipient || "")).trim(),
      byline: cfg.byline || "",
      correspondence_date: String(fieldValue("nc-mr-pub-cdate", cfg.correspondenceDate || "")).trim(),
    };
  }

  function escapeHtml(value) {
    return String(value == null ? "" : value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function usableNeedle(needle) {
    return String(needle || "").trim().length >= 3;
  }

  function findNeedle(text, needle) {
    var hits = [];
    if (!text || !usableNeedle(needle)) {
      return hits;
    }
    var escaped = String(needle).replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
    var re;
    try {
      re = new RegExp("(^|[^\\p{L}\\p{N}_])(" + escaped + ")(?![\\p{L}\\p{N}_])", "giu");
    } catch (err) {
      re = new RegExp("(^|[^A-Za-z0-9_])(" + escaped + ")(?![A-Za-z0-9_])", "gi");
    }
    var match;
    while ((match = re.exec(text))) {
      hits.push({
        start: match.index + match[1].length,
        length: match[2].length,
        excerpt: match[2],
      });
    }
    return hits;
  }

  function patternHits(text) {
    var hits = [];
    var patterns = [
      { kind: "email", label: "Email address", re: /[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/gi },
      { kind: "url", label: "Web address", re: /\b(?:https?:\/\/|www\.)[^\s<>"']+/gi },
      { kind: "handle", label: "Social handle", re: /(^|[^\w.])(@[A-Za-z0-9_]{3,30})\b/g },
      { kind: "phone", label: "Telephone number", re: /(?:\+?1[\s.\-]?)?(?:\(?\d{3}\)?[\s.\-]?)\d{3}[\s.\-]?\d{4}/g },
      { kind: "address", label: "Possible street address", re: /\b\d{1,6}\s+[A-Za-z0-9.'\-]+\s+(?:street|st|avenue|ave|road|rd|boulevard|blvd|lane|ln|drive|dr|court|ct|way|place|pl)\b\.?/gi },
      { kind: "id", label: "Possible identification number", re: /\b\d{3}-\d{2}-\d{4}\b/g },
    ];
    patterns.forEach(function (item) {
      var match;
      item.re.lastIndex = 0;
      while ((match = item.re.exec(text))) {
        var excerpt = match[2] || match[0];
        var start = match[2] ? match.index + match[1].length : match.index;
        if (item.kind === "phone" && excerpt.replace(/\D+/g, "").length < 10) {
          continue;
        }
        hits.push({
          kind: item.kind,
          label: item.label,
          excerpt: excerpt,
          start: start,
          length: excerpt.length,
        });
      }
    });
    return hits;
  }

  function scan() {
    var cfg = config();
    var fields = currentFields();
    var labels = {
      title: "Public title",
      body: "Public letter text",
      recipient: "Public recipient",
      byline: "Public credit",
      correspondence_date: "Correspondence date",
      writer_name: "Possible writer name",
      recipient_name: "Possible recipient name",
      email: "Email address",
      email_handle: "Email handle",
    };
    var findings = [];
    var needles = Array.isArray(cfg.needles) ? cfg.needles : [];
    Object.keys(fields).forEach(function (field) {
      var text = fields[field] || "";
      needles.forEach(function (needle) {
        if (cfg.permissionMode === "named" && field === "byline" && needle.kind === "writer_name") {
          return;
        }
        findNeedle(text, needle.needle).forEach(function (hit) {
          findings.push({
            field: field,
            kind: needle.kind,
            label: labels[needle.kind] || needle.kind,
            where: labels[field] || field,
            excerpt: hit.excerpt,
            start: hit.start,
          });
        });
      });
      patternHits(text).forEach(function (hit) {
        findings.push({
          field: field,
          kind: hit.kind,
          label: hit.label,
          where: labels[field] || field,
          excerpt: hit.excerpt,
          start: hit.start,
        });
      });
    });
    findings.sort(function (a, b) {
      return String(b.excerpt || "").length - String(a.excerpt || "").length;
    });
    var kept = [];
    findings.forEach(function (item) {
      var covered = kept.some(function (prev) {
        if (prev.field !== item.field || prev.kind !== item.kind) {
          return false;
        }
        var prevEnd = prev.start + String(prev.excerpt || "").length;
        var itemEnd = item.start + String(item.excerpt || "").length;
        return item.start >= prev.start && itemEnd <= prevEnd;
      });
      if (!covered) {
        kept.push(item);
      }
    });
    return kept;
  }

  function summaryFor(count) {
    if (count === 0) {
      return "No likely identifying details were flagged. Others may remain.";
    }
    if (count === 1) {
      return "1 possible identifying detail found. Others may remain.";
    }
    return count + " possible identifying details found. Others may remain.";
  }

  function renderScan() {
    var box = $("nc-mr-pub-scan");
    if (!box) {
      return;
    }
    var findings = scan();
    var html = '<p class="eyebrow">Identifying details</p>';
    html += '<p class="nc-mr-pub__preview-note">' + escapeHtml(summaryFor(findings.length)) + "</p>";
    if (findings.length) {
      html += '<ul class="nc-mr-pub__scan-list">';
      findings.forEach(function (item, index) {
        html +=
          '<li><button type="button" class="nc-mr-pub__scan-item" data-nc-mr-scan-index="' +
          index +
          '">' +
          escapeHtml(item.label + " in " + item.where + ": " + item.excerpt) +
          "</button></li>";
      });
      html += "</ul>";
    }
    box.innerHTML = html;
    box._findings = findings;
  }

  function locate(finding) {
    if (!finding || finding.field !== "body") {
      var targetId = finding && finding.field === "recipient" ? "nc-mr-pub-recipient" : "nc-mr-pub-body";
      var other = $(targetId);
      if (other && other.focus) {
        other.focus();
      }
      return;
    }
    var body = $("nc-mr-pub-body");
    if (!body) {
      return;
    }
    body.focus();
    if (typeof body.setSelectionRange === "function") {
      body.setSelectionRange(finding.start, finding.start + String(finding.excerpt || "").length);
    }
  }

  function canonicalPayload() {
    var cfg = config();
    var fields = currentFields();
    return [
      "title=" + String(fields.title || "").trim(),
      "body=" + String(fields.body || ""),
      "published_on=" + String(cfg.publishedOn || "").trim(),
      "correspondence_date=" + String(fields.correspondence_date || "").trim(),
      "recipient=" + String(fields.recipient || "").trim(),
      "permission_mode=" + String(cfg.permissionMode || "").trim(),
      "permission_credit=" + String(cfg.permissionCredit || "").trim(),
      "visibility=" + String(cfg.visibility || "").trim(),
      "protective_hold=" + String(cfg.protectiveHold || "").trim(),
      "withdrawal_status=" + String(cfg.withdrawalStatus || "").trim(),
      "updated_at=" + String(cfg.updatedAt || "").trim(),
    ].join("\n");
  }

  function bytesToHex(bytes) {
    return Array.prototype.map
      .call(bytes, function (b) {
        return ("0" + b.toString(16)).slice(-2);
      })
      .join("");
  }

  /* Local SHA-256 fallback when Web Crypto is unavailable. Not a security boundary. */
  function sha256Fallback(text) {
    function rotr(n, x) {
      return (x >>> n) | (x << (32 - n));
    }
    var K = [
      0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
      0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
      0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
      0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
      0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
      0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
      0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
      0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2,
    ];
    var bytes = [];
    if (typeof TextEncoder !== "undefined") {
      bytes = Array.prototype.slice.call(new TextEncoder().encode(text));
    } else {
      var utf8 = unescape(encodeURIComponent(text));
      for (var i = 0; i < utf8.length; i++) {
        bytes.push(utf8.charCodeAt(i));
      }
    }
    var bitLen = bytes.length * 8;
    bytes.push(0x80);
    while ((bytes.length % 64) !== 56) {
      bytes.push(0);
    }
    for (var s = 7; s >= 0; s--) {
      bytes.push((bitLen / Math.pow(2, s * 8)) & 0xff);
    }
    var H = [0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a, 0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19];
    for (var offset = 0; offset < bytes.length; offset += 64) {
      var w = new Array(64);
      for (var t = 0; t < 16; t++) {
        w[t] =
          (bytes[offset + t * 4] << 24) |
          (bytes[offset + t * 4 + 1] << 16) |
          (bytes[offset + t * 4 + 2] << 8) |
          bytes[offset + t * 4 + 3];
      }
      for (t = 16; t < 64; t++) {
        var s0 = rotr(7, w[t - 15]) ^ rotr(18, w[t - 15]) ^ (w[t - 15] >>> 3);
        var s1 = rotr(17, w[t - 2]) ^ rotr(19, w[t - 2]) ^ (w[t - 2] >>> 10);
        w[t] = (w[t - 16] + s0 + w[t - 7] + s1) | 0;
      }
      var a = H[0], b = H[1], c = H[2], d = H[3], e = H[4], f = H[5], g = H[6], h = H[7];
      for (t = 0; t < 64; t++) {
        var S1 = rotr(6, e) ^ rotr(11, e) ^ rotr(25, e);
        var ch = (e & f) ^ (~e & g);
        var temp1 = (h + S1 + ch + K[t] + w[t]) | 0;
        var S0 = rotr(2, a) ^ rotr(13, a) ^ rotr(22, a);
        var maj = (a & b) ^ (a & c) ^ (b & c);
        var temp2 = (S0 + maj) | 0;
        h = g;
        g = f;
        f = e;
        e = (d + temp1) | 0;
        d = c;
        c = b;
        b = a;
        a = (temp1 + temp2) | 0;
      }
      H[0] = (H[0] + a) | 0;
      H[1] = (H[1] + b) | 0;
      H[2] = (H[2] + c) | 0;
      H[3] = (H[3] + d) | 0;
      H[4] = (H[4] + e) | 0;
      H[5] = (H[5] + f) | 0;
      H[6] = (H[6] + g) | 0;
      H[7] = (H[7] + h) | 0;
    }
    var out = [];
    for (var hi = 0; hi < 8; hi++) {
      out.push((H[hi] >>> 24) & 0xff, (H[hi] >>> 16) & 0xff, (H[hi] >>> 8) & 0xff, H[hi] & 0xff);
    }
    return bytesToHex(out);
  }

  function sha256Hex(text) {
    if (window.crypto && window.crypto.subtle && typeof TextEncoder !== "undefined") {
      return window.crypto.subtle.digest("SHA-256", new TextEncoder().encode(text)).then(function (buf) {
        return bytesToHex(new Uint8Array(buf));
      }).catch(function () {
        return sha256Fallback(text);
      });
    }
    try {
      return Promise.resolve(sha256Fallback(text));
    } catch (err) {
      return Promise.resolve("");
    }
  }

  function showConfirmError(message) {
    var box = document.querySelector("[data-nc-mr-pub-confirm]");
    if (!box) {
      return;
    }
    var note = box.querySelector("[data-nc-mr-pub-confirm-error]");
    if (!note) {
      note = document.createElement("p");
      note.className = "nc-mr-pub__preview-note";
      note.setAttribute("data-nc-mr-pub-confirm-error", "1");
      box.insertBefore(note, box.firstChild);
    }
    note.textContent = message;
  }

  function refreshToken() {
    var input = $("nc-mr-pub-confirm-token");
    if (!input) {
      return Promise.resolve("");
    }
    return sha256Hex(canonicalPayload()).then(function (hex) {
      if (hex && /^[a-f0-9]{64}$/.test(hex)) {
        input.value = hex;
        return hex;
      }
      input.value = "";
      return "";
    });
  }

  function prepareConfirm() {
    return refreshToken().then(function (hex) {
      if (!hex) {
        showConfirmError("This browser could not confirm the exact version. Reload the letter and try again. Nothing was published.");
        return false;
      }
      return true;
    });
  }

  function bind() {
    var scanBox = $("nc-mr-pub-scan");
    var body = $("nc-mr-pub-body");
    var recipient = $("nc-mr-pub-recipient");
    var cdate = $("nc-mr-pub-cdate");
    renderScan();
    refreshToken();
    ["input", "change"].forEach(function (evt) {
      if (body) {
        body.addEventListener(evt, function () {
          renderScan();
          refreshToken();
        });
      }
      if (recipient) {
        recipient.addEventListener(evt, function () {
          renderScan();
          refreshToken();
        });
      }
      if (cdate) {
        cdate.addEventListener(evt, function () {
          renderScan();
          refreshToken();
        });
      }
    });
    if (scanBox) {
      scanBox.addEventListener("click", function (event) {
        var btn = event.target.closest("[data-nc-mr-scan-index]");
        if (!btn || !scanBox._findings) {
          return;
        }
        locate(scanBox._findings[Number(btn.getAttribute("data-nc-mr-scan-index"))]);
      });
    }
    window.ncMrPreparePublishConfirm = prepareConfirm;
    var previous = window.ncMrActivatePublishConfirm;
    window.ncMrActivatePublishConfirm = function () {
      prepareConfirm().then(function (ok) {
        if (ok && typeof previous === "function") {
          previous();
        } else if (!ok && typeof previous === "function") {
          previous();
        }
      });
    };
    var form = document.querySelector("[data-nc-mr-pub-approve-form]");
    if (form) {
      form.addEventListener("submit", function (event) {
        if (form.getAttribute("data-nc-mr-confirm-ready") === "1") {
          form.removeAttribute("data-nc-mr-confirm-ready");
          return;
        }
        event.preventDefault();
        if (confirmBusy) {
          return;
        }
        confirmBusy = true;
        prepareConfirm().then(function (ok) {
          confirmBusy = false;
          if (!ok) {
            return;
          }
          form.setAttribute("data-nc-mr-confirm-ready", "1");
          if (typeof form.requestSubmit === "function") {
            form.requestSubmit();
          } else {
            form.submit();
          }
        });
      });
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bind);
  } else {
    bind();
  }
})();
