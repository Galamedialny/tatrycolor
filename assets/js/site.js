(function () {
  // hero slider
  var hero = document.querySelector('.hero');
  if (hero) {
    var slides = hero.querySelectorAll('.slide'), dots = hero.querySelectorAll('.hero-dots button'), i = 0, t;
    var go = function (n) { slides[i].classList.remove('on'); dots[i] && dots[i].classList.remove('on'); i = (n + slides.length) % slides.length; slides[i].classList.add('on'); dots[i] && dots[i].classList.add('on'); };
    var auto = function () { clearInterval(t); t = setInterval(function () { go(i + 1); }, 6000); };
    dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); auto(); }); });
    var l = hero.querySelector('.hero-arr.l'), r = hero.querySelector('.hero-arr.r');
    l && l.addEventListener('click', function () { go(i - 1); auto(); });
    r && r.addEventListener('click', function () { go(i + 1); auto(); });
    if (slides.length > 1) auto();
  }
  // product gallery
  var main = document.getElementById('pdMain');
  document.querySelectorAll('.pd-thumbs button').forEach(function (b) {
    b.addEventListener('click', function () {
      main.src = b.dataset.src;
      document.querySelectorAll('.pd-thumbs button').forEach(function (x) { x.classList.remove('on'); });
      b.classList.add('on');
    });
  });
  // lightbox (gallery + product image)
  var lb = document.createElement('div');
  lb.className = 'lightbox';
  lb.innerHTML = '<button aria-label="Zavrieť"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button><img alt="">';
  document.body.appendChild(lb);
  var open = function (src) { lb.querySelector('img').src = src; lb.classList.add('on'); };
  lb.addEventListener('click', function () { lb.classList.remove('on'); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') lb.classList.remove('on'); });
  document.querySelectorAll('.gallery a').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); open(a.href); }); });
  var pdm = document.querySelector('.pd-main');
  pdm && pdm.addEventListener('click', function () { if (main) open(main.src); });
  // sort select
  var s = document.getElementById('sortSel');
  s && s.addEventListener('change', function () { s.form.submit(); });
})();
