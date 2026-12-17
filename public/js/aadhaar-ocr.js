/*
 * Reads the Aadhaar number from an uploaded Aadhaar card IMAGE and fills the Aadhaar-number box.
 *
 * Privacy: the OCR runs inside the visitor's own browser (tesseract.js). The card image is never sent anywhere
 * by this script - it is only submitted with the form, exactly as before. Only the OCR library files are fetched
 * (from the jsDelivr CDN) the first time an image is chosen.
 *
 * Safety: a number is filled in ONLY when exactly one 12-digit candidate passes the Aadhaar (Verhoeff) check digit.
 * It is always shown in an editable box with a "please verify" note, and never overwrites something the person typed.
 * PDFs cannot be read here, so for a PDF the number is typed by hand.
 *
 * Usage:  <input type="file" data-aadhaar-file data-aadhaar-target="#aadhaar_number" data-aadhaar-status="#aadhaar_status">
 */
(function () {
  'use strict';

  // ---- Verhoeff check digit (used by Aadhaar) -------------------------------------------------
  var D = [[0,1,2,3,4,5,6,7,8,9],[1,2,3,4,0,6,7,8,9,5],[2,3,4,0,1,7,8,9,5,6],[3,4,0,1,2,8,9,5,6,7],[4,0,1,2,3,9,5,6,7,8],
           [5,9,8,7,6,0,4,3,2,1],[6,5,9,8,7,1,0,4,3,2],[7,6,5,9,8,2,1,0,4,3],[8,7,6,5,9,3,2,1,0,4],[9,8,7,6,5,4,3,2,1,0]];
  var P = [[0,1,2,3,4,5,6,7,8,9],[1,5,7,6,2,8,3,0,9,4],[5,8,0,3,7,9,6,1,4,2],[8,9,1,6,0,4,3,5,2,7],
           [9,4,5,3,1,2,6,8,7,0],[4,2,8,6,5,7,3,9,0,1],[2,7,9,3,8,0,6,4,1,5],[7,0,4,6,9,1,3,2,5,8]];
  function verhoeff(num) {
    var c = 0, d = String(num).split('').reverse();
    for (var i = 0; i < d.length; i++) { c = D[c][P[i % 8][parseInt(d[i], 10)]]; }
    return c === 0;
  }

  /** Pull Aadhaar candidates out of raw OCR text. Returns the unique valid ones. */
  function findAadhaar(text) {
    var found = {}, t = String(text).replace(/[^\d\s]/g, ' ');
    // 4-4-4 groups that are not part of a longer digit run (a 16-digit Virtual ID must not be mistaken for an Aadhaar number)
    var re = /(?<!\d)(?<!\d\s)([2-9]\d{3})\s?(\d{4})\s?(\d{4})(?!\s?\d)/g, m;
    while ((m = re.exec(t)) !== null) {
      var n = m[1] + m[2] + m[3];
      if (verhoeff(n)) { found[n] = true; }
    }
    return Object.keys(found);
  }

  // ---- image preparation ---------------------------------------------------------------------
  function prepare(file) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file), img = new Image();
      img.onload = function () {
        var scale = Math.min(2200 / img.width, 2200 / img.height, 2);   // enough detail for small digits, not huge
        if (img.width * scale < 1400) { scale = 1400 / img.width; }
        var c = document.createElement('canvas');
        c.width = Math.round(img.width * scale); c.height = Math.round(img.height * scale);
        var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
        var px = x.getImageData(0, 0, c.width, c.height), a = px.data;
        for (var i = 0; i < a.length; i += 4) {                          // grayscale + contrast stretch
          var g = 0.299 * a[i] + 0.587 * a[i + 1] + 0.114 * a[i + 2];
          g = Math.max(0, Math.min(255, (g - 110) * 1.6 + 110));
          a[i] = a[i + 1] = a[i + 2] = g;
        }
        x.putImageData(px, 0, 0);
        URL.revokeObjectURL(url);
        resolve(c);
      };
      img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('image')); };
      img.src = url;
    });
  }

  var libPromise = null;
  function loadLib() {
    if (window.Tesseract) { return Promise.resolve(window.Tesseract); }
    if (!libPromise) {
      libPromise = new Promise(function (resolve, reject) {
        var s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
        s.onload = function () { resolve(window.Tesseract); };
        s.onerror = function () { libPromise = null; reject(new Error('lib')); };
        document.head.appendChild(s);
      });
    }
    return libPromise;
  }

  var worker = null;
  function getWorker(T) {
    if (!worker) {
      worker = T.createWorker('eng').then(function (w) {
        return w.setParameters({ tessedit_char_whitelist: '0123456789 ', tessedit_pageseg_mode: '11' }).then(function () { return w; });
      });
    }
    return worker;
  }

  function show(el, msg, kind) {
    if (!el) { return; }
    el.textContent = msg;
    el.className = 'text-xs mt-1 ' + (kind === 'ok' ? 'font-semibold text-green-700' : kind === 'warn' ? 'text-amber-700' : 'text-stone-500');
  }

  function attach(input) {
    var target = document.querySelector(input.getAttribute('data-aadhaar-target'));
    var status = document.querySelector(input.getAttribute('data-aadhaar-status'));
    if (!target) { return; }
    var run = 0;

    target.addEventListener('input', function () { target.dataset.auto = ''; });   // typing by hand takes over

    input.addEventListener('change', function () {
      var f = input.files && input.files[0];
      var mine = ++run;
      if (!f) { return; }
      if (!/^image\/(jpeg|png)$/.test(f.type)) {
        show(status, 'PDF से नंबर अपने-आप नहीं पढ़ा जाता — कृपया आधार नंबर स्वयं लिखें।', 'warn');
        return;
      }
      if (target.value && target.dataset.auto !== '1') { return; }               // never overwrite what the person typed

      show(status, 'आधार कार्ड से नंबर पढ़ा जा रहा है… (पहली बार थोड़ा समय लग सकता है)', 'info');
      Promise.all([prepare(f), loadLib()]).then(function (r) {
        return getWorker(r[1]).then(function (w) { return w.recognize(r[0]); });
      }).then(function (res) {
        if (mine !== run) { return; }
        var c = findAadhaar(res.data.text);
        if (c.length === 1) {
          target.value = c[0].replace(/(\d{4})(?=\d)/g, '$1 ');
          target.dataset.auto = '1';
          target.dispatchEvent(new Event('change', { bubbles: true }));
          show(status, '✔ आधार नंबर कार्ड से पढ़ लिया गया — कृपया एक बार जाँच लें।', 'ok');
        } else if (c.length > 1) {
          show(status, 'कार्ड पर एक से अधिक नंबर मिले — कृपया सही आधार नंबर स्वयं लिखें।', 'warn');
        } else {
          show(status, 'नंबर साफ़ पढ़ा नहीं जा सका — कृपया स्वयं लिखें (या साफ़ फोटो चुनें)।', 'warn');
        }
      }).catch(function () {
        if (mine === run) { show(status, 'नंबर अपने-आप नहीं पढ़ा जा सका — कृपया स्वयं लिखें।', 'warn'); }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var list = document.querySelectorAll('input[type=file][data-aadhaar-file]');
    for (var i = 0; i < list.length; i++) { attach(list[i]); }
  });
  window.AadhaarOCR = { verhoeff: verhoeff, find: findAadhaar };
})();
