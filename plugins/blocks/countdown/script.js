/* Live-updates countdown blocks once a minute. */
(function () {
  function tick() {
    document.querySelectorAll('[data-ovl-countdown]').forEach(function (el) {
      var left = Number(el.getAttribute('data-ovl-countdown')) * 1000 - Date.now();
      var units = el.querySelectorAll('.ovl-countdown__units strong');
      if (left <= 0) {
        var box = el.querySelector('.ovl-countdown__units');
        if (box) { var p = document.createElement('p'); p.className = 'ovl-countdown__done'; p.textContent = el.getAttribute('data-done'); box.replaceWith(p); }
        return;
      }
      if (units.length === 3) {
        units[0].textContent = Math.floor(left / 864e5);
        units[1].textContent = Math.floor(left % 864e5 / 36e5);
        units[2].textContent = Math.floor(left % 36e5 / 6e4);
      }
    });
  }
  tick();
  setInterval(tick, 30000);
})();
