(function () {
  'use strict';

  function parseOptions(el) {
    try {
      var s = el.getAttribute('data-tis-options') || '{}';
      var o = JSON.parse(s);
      return {
        autoplay: Boolean(o.autoplay),
        interval: Math.max(1000, Number(o.interval || 3000)),
        arrows: Boolean(o.arrows),
        dots: Boolean(o.dots),
        effect: o.effect === 'fade' ? 'fade' : 'slide',
      };
    } catch (e) {
      return { autoplay: true, interval: 3000, arrows: true, dots: true, effect: 'slide' };
    }
  }

  function Slider(root) {
    this.root = root;
    this.viewport = root.querySelector('.tis-slider-viewport');
    this.track = root.querySelector('.tis-slider-track');
    this.slides = Array.prototype.slice.call(root.querySelectorAll('.tis-slide'));
    this.options = parseOptions(root);
    this.index = Math.max(0, this.slides.findIndex(function(s){ return s.classList.contains('is-active'); }));
    if (this.index < 0) this.index = 0;
    this.timer = null;
    this.isPointerDown = false;
    this.pointerStartX = 0;
    this.trackStartX = 0;
    this.bind();
    this.layout();
    if (this.options.dots) this.buildDots();
    if (this.options.autoplay) this.start();
  }

  Slider.prototype.bind = function () {
    var self = this;

    var prevBtn = this.root.querySelector('.tis-prev');
    var nextBtn = this.root.querySelector('.tis-next');
    if (prevBtn) prevBtn.addEventListener('click', function(){ self.prev(); });
    if (nextBtn) nextBtn.addEventListener('click', function(){ self.next(); });

    this.root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') self.prev();
      if (e.key === 'ArrowRight') self.next();
    });

    // Pause on hover
    this.root.addEventListener('mouseenter', function(){ self.stop(); });
    this.root.addEventListener('mouseleave', function(){ if (self.options.autoplay) self.start(); });

    // Touch/drag
    var onPointerDown = function (e) {
      self.isPointerDown = true;
      self.pointerStartX = (e.touches ? e.touches[0].clientX : e.clientX);
      self.trackStartX = -self.index * self.viewport.clientWidth;
      self.stop();
    };
    var onPointerMove = function (e) {
      if (!self.isPointerDown || self.options.effect === 'fade') return;
      var x = (e.touches ? e.touches[0].clientX : e.clientX);
      var delta = x - self.pointerStartX;
      self.track.style.transition = 'none';
      self.setX(self.trackStartX + delta);
    };
    var onPointerUp = function (e) {
      if (!self.isPointerDown) return;
      self.isPointerDown = false;
      self.track.style.transition = '';
      var x = (e.changedTouches ? e.changedTouches[0].clientX : e.clientX);
      var delta = x - self.pointerStartX;
      var threshold = self.viewport.clientWidth * 0.2;
      if (delta > threshold) self.prev();
      else if (delta < -threshold) self.next();
      else self.go(self.index);
      if (self.options.autoplay) self.start();
    };

    this.viewport.addEventListener('mousedown', onPointerDown);
    this.viewport.addEventListener('mousemove', onPointerMove);
    document.addEventListener('mouseup', onPointerUp);
    this.viewport.addEventListener('touchstart', onPointerDown, { passive: true });
    this.viewport.addEventListener('touchmove', onPointerMove, { passive: true });
    this.viewport.addEventListener('touchend', onPointerUp);

    window.addEventListener('resize', function(){ self.layout(); self.go(self.index, false); });
  };

  Slider.prototype.layout = function () {
    // Ensure slide widths match viewport
    var width = this.viewport.clientWidth;
    for (var i = 0; i < this.slides.length; i++) {
      this.slides[i].style.minWidth = width + 'px';
    }
  };

  Slider.prototype.setX = function (x) {
    this.track.style.transform = 'translate3d(' + x + 'px,0,0)';
  };

  Slider.prototype.go = function (idx, animate) {
    if (animate === undefined) animate = true;
    idx = Math.max(0, Math.min(idx, this.slides.length - 1));
    this.index = idx;
    for (var i = 0; i < this.slides.length; i++) {
      this.slides[i].classList.toggle('is-active', i === idx);
    }
    if (this.options.effect === 'slide') {
      if (!animate) this.track.style.transition = 'none';
      this.setX(-idx * this.viewport.clientWidth);
      if (!animate) {
        // force reflow to apply no-transition immediately, then restore
        void this.track.offsetHeight;
        this.track.style.transition = '';
      }
    }
    this.updateDots();
  };

  Slider.prototype.prev = function () {
    this.go(this.index - 1);
  };

  Slider.prototype.next = function () {
    this.go(this.index + 1);
  };

  Slider.prototype.start = function () {
    var self = this;
    clearInterval(this.timer);
    this.timer = setInterval(function () {
      var next = (self.index + 1) % self.slides.length;
      self.go(next);
    }, this.options.interval);
  };

  Slider.prototype.stop = function () {
    clearInterval(this.timer);
  };

  Slider.prototype.buildDots = function () {
    var dotsRoot = this.root.querySelector('.tis-dots');
    if (!dotsRoot) return;
    dotsRoot.innerHTML = '';
    this.dotButtons = [];
    for (var i = 0; i < this.slides.length; i++) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'tis-dot' + (i === this.index ? ' is-active' : '');
      btn.setAttribute('aria-label', 'Go to slide ' + (i + 1));
      var self = this;
      (function (index) {
        btn.addEventListener('click', function(){ self.go(index); });
      })(i);
      dotsRoot.appendChild(btn);
      this.dotButtons.push(btn);
    }
  };

  Slider.prototype.updateDots = function () {
    if (!this.dotButtons) return;
    for (var i = 0; i < this.dotButtons.length; i++) {
      this.dotButtons[i].classList.toggle('is-active', i === this.index);
    }
  };

  function init() {
    var sliders = document.querySelectorAll('.tis-slider');
    for (var i = 0; i < sliders.length; i++) {
      // Attach once
      if (sliders[i].__tis_inited) continue;
      sliders[i].__tis_inited = true;
      new Slider(sliders[i]);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();


