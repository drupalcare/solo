/**
 * @param {Object} Drupal
 *   The Drupal JavaScript API object.
 * @param {Function} once
 *   The core once() helper, so each element is processed once.
 * @file
 * Solo Preloader (Load + Navigation aware).
 *
 * Three responsibilities:
 * 1. Detect real navigation clicks (isRealNavigationClick): left click only, no
 *    modifiers, real href, same origin, not toolbar/excluded, not an anchor on
 *    this page. A click or submit that another script cancels (Ajax, modals)
 *    is only known after it ran, so the overlay is taken away again then.
 *    Forms follow the same rules (isRealNavigationSubmit). The attribute
 *    data-solo-preloader-ignore on a link or a form keeps the overlay away.
 * 2. Show preloader instantly on valid click (showPreloader): remove hidden/
 *    removed classes, set aria-hidden=false, lock scroll (solo-preloader-active
 *    on html). Uses capture phase so overlay appears before browser navigates.
 * 3. Hide when page is ready: DOMContentLoaded (dom_ready) or window.load,
 *    configurable via data-solo-preloader-hide-on attribute. Runs percent animation, fallback
 *    timeout, then transition out (fade, slide, zoom, blur per CSS class) and
 *    remove from layout; unlockPage() cleans up scroll lock after transition.
 *
 * Flow: click → validate → show overlay → browser navigates → new page load →
 * DOMContentLoaded or window.load → hide. Does not prevent default, use Ajax,
 * or touch history API. Does not run when library not attached (server-side
 * disabled). Does not trigger on back/forward or programmatic redirects; a page
 * the browser restores from its back/forward cache drops the overlay.
 *
 * No minimum display time: hide as soon as the configured event fires (depends
 * on page size). Max display is configurable (data-solo-preloader-max-display seconds) as
 * fallback if the event never fires, or if a click does not leave the page (a
 * file download).
 *
 * While the overlay covers the page after a click or submit, the page behind it
 * is inert, so the keyboard cannot reach hidden controls. Escape closes the
 * overlay.
 *
 * Also: force-show mode, reduced motion, once-binding, no duplicate listeners.
 */

(function (Drupal, once) {
  const DEFAULT_MAX_DISPLAY_MS = 8000;
  const HIDDEN_TRANSITION_MS = 400;
  const FORCE_SHOW_TIMEOUT_MS = 30000;

  // The pending end of the overlay: its maximum display time, and the end of
  // its exit transition.
  let displayTimeoutId = null;
  let hideTimeoutId = null;

  // The parts of the page made inert behind the overlay, and what had focus.
  let inertElements = [];
  let focusedBefore = null;

  function clearTimers() {
    window.clearTimeout(displayTimeoutId);
    window.clearTimeout(hideTimeoutId);
  }

  function getPreloader() {
    return document.getElementById('solo-preloader');
  }

  function lockPage() {
    document.documentElement.classList.add('solo-preloader-active');
  }

  function unlockPage() {
    document.documentElement.classList.remove('solo-preloader-active');
  }

  function blockFocusBehind(el) {
    if (inertElements.length) return;

    focusedBefore = document.activeElement;
    inertElements = [...el.parentElement.children].filter(
      (element) => element !== el && !element.inert,
    );
    inertElements.forEach((element) => {
      element.inert = true;
    });
  }

  function allowFocusBehind() {
    if (!inertElements.length) return;

    inertElements.forEach((element) => {
      element.inert = false;
    });
    inertElements = [];
    // Inert took the focus away. Give it back, unless it is somewhere else now.
    if (
      document.activeElement === document.body &&
      focusedBefore?.isConnected
    ) {
      focusedBefore.focus({ preventScroll: true });
    }
    focusedBefore = null;
  }

  function hidePreloader(el, delay) {
    if (!el) return;

    clearTimers();
    allowFocusBehind();

    // Remove instant-show (transition: none) and force a reflow so the browser
    // picks up the real transition before we add --hidden. Without the reflow,
    // both class changes batch into one frame and the exit animation is skipped.
    el.classList.remove('solo-preloader--instant-show');
    el.getBoundingClientRect();

    el.classList.add('solo-preloader--hidden');
    el.setAttribute('aria-hidden', 'true');

    const timeout = delay >= 0 ? delay : HIDDEN_TRANSITION_MS;

    hideTimeoutId = window.setTimeout(function () {
      if (el.parentNode) {
        el.classList.add('solo-preloader--removed');
      }
      unlockPage();
    }, timeout);
  }

  function showPreloader(el, maxDisplayMs, transitionDelay) {
    if (!el) return;

    clearTimers();

    const percentEl = el.querySelector('.solo-preloader__percent');
    if (percentEl) percentEl.textContent = '0%';

    const barFillEl = el.querySelector('.solo-preloader__bar-fill');
    if (barFillEl) barFillEl.style.width = '0%';

    const barPercentEl = el.querySelector('.solo-preloader__bar-percent');
    if (barPercentEl) barPercentEl.textContent = '0%';

    el.classList.remove('solo-preloader--hidden');
    el.classList.remove('solo-preloader--removed');
    el.classList.add('solo-preloader--instant-show');
    el.setAttribute('aria-hidden', 'false');

    lockPage();

    // Nothing tells the page that a click did not leave it, for example when
    // the server answers with a download, so the overlay always ends by itself.
    displayTimeoutId = window.setTimeout(function () {
      hidePreloader(el, transitionDelay);
    }, maxDisplayMs);
  }

  // Takes the overlay away at once, without its exit transition.
  function removePreloader(el) {
    clearTimers();
    allowFocusBehind();
    el.classList.add('solo-preloader--hidden', 'solo-preloader--removed');
    el.classList.remove('solo-preloader--instant-show');
    el.setAttribute('aria-hidden', 'true');
    unlockPage();
  }

  function isRealNavigationClick(event, link) {
    if (!link) return false;

    if (event.button !== 0) return false;
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)
      return false;

    const href = link.getAttribute('href');
    if (!href) return false;

    if (href.startsWith('#')) return false;
    if (/^javascript:/.test(href)) return false;
    if (link.hasAttribute('download')) return false;
    if (link.target && link.target !== '_self') return false;

    if (link.origin !== window.location.origin) return false;
    // A fragment on this same page only scrolls.
    if (
      link.href.includes('#') &&
      link.pathname === window.location.pathname &&
      link.search === window.location.search
    )
      return false;
    if (link.closest('#toolbar-bar')) return false;
    if (link.hasAttribute('data-solo-preloader-ignore')) return false;

    return true;
  }

  // The same rule for a form: a new tab, a frame, a dialog or another program
  // (mailto:) keeps this page.
  // Attributes are read, because a field named "target" or "method" hides the
  // property. The clicked button's own value wins over the form's.
  function isRealNavigationSubmit(event) {
    const form = event.target;
    if (form.closest('#toolbar-bar')) return false;
    if (form.hasAttribute('data-solo-preloader-ignore')) return false;

    const value = (name) =>
      event.submitter?.getAttribute(`form${name}`) ?? form.getAttribute(name);

    const target = value('target');
    if (target && target.toLowerCase() !== '_self') return false;

    // A link resolves the address as the browser does, and never throws.
    const address = document.createElement('a');
    address.href = value('action') ?? '';
    if (!/^https?:$/.test(address.protocol)) return false;

    return value('method')?.toLowerCase() !== 'dialog';
  }

  function attachNavigationListener(el, maxDisplayMs, transitionDelay) {
    if (document.body.hasAttribute('data-solo-preloader-nav')) return;

    document.body.setAttribute('data-solo-preloader-nav', 'true');

    // Use capture phase so the preloader shows before the link’s default action (navigation).
    // That way the overlay is painted immediately on click, then the page unloads.
    // The other handlers have not run yet at that point, so whether one of them
    // cancelled the event is read in a new task, after all of them.
    // One event can start another, such as a link that sends a form, so only the
    // newest one decides.
    let newestEvent = null;
    const isShown = () => !el.classList.contains('solo-preloader--hidden');
    const showFor = (event) => {
      if (!el.isConnected) return;

      newestEvent = event;
      showPreloader(el, maxDisplayMs, transitionDelay);
      window.setTimeout(function () {
        if (event !== newestEvent) return;

        if (event.defaultPrevented) removePreloader(el);
        else if (isShown()) blockFocusBehind(el);
      }, 0);
    };

    // In the capture phase, and stopped, so that the same key press does not
    // also close a popup behind the overlay.
    document.addEventListener(
      'keydown',
      function (event) {
        if (event.key !== 'Escape' || !el.isConnected || !isShown()) return;

        event.stopPropagation();
        removePreloader(el);
      },
      true,
    );

    document.addEventListener(
      'click',
      function (event) {
        const link = event.target.closest('a');
        if (!isRealNavigationClick(event, link)) return;

        showFor(event);
      },
      true,
    );

    document.addEventListener(
      'submit',
      function (event) {
        if (isRealNavigationSubmit(event)) showFor(event);
      },
      true,
    );

    // Back and Forward can restore this page as it was left: overlay shown.
    window.addEventListener('pageshow', function (event) {
      if (event.persisted) removePreloader(el);
    });
  }

  function run() {
    if (
      !document.documentElement.classList.contains('solo-preloader-enabled')
    ) {
      return;
    }
    const el = getPreloader();
    if (!el) return;

    // Reads the new attribute first. Deprecated in 2.0, still supported:
    // data-hide-on, data-max-display and data-force-show (old partials).
    const attr = (name) =>
      el.getAttribute(`data-solo-preloader-${name}`) ??
      el.getAttribute(`data-${name}`);

    const hideOnAttr = attr('hide-on');
    const hideOn = hideOnAttr === 'dom_ready' ? 'dom_ready' : 'load';

    const prefersReducedMotion = window.matchMedia(
      '(prefers-reduced-motion: reduce)',
    ).matches;

    const transitionDelay = prefersReducedMotion ? 0 : HIDDEN_TRANSITION_MS;

    const maxDisplaySec = parseInt(attr('max-display'), 10);
    const maxDisplayMs =
      Number.isNaN(maxDisplaySec) || maxDisplaySec < 3 || maxDisplaySec > 60
        ? DEFAULT_MAX_DISPLAY_MS
        : maxDisplaySec * 1000;

    attachNavigationListener(el, maxDisplayMs, transitionDelay);

    const forceShow = attr('force-show') === 'true';
    let fallbackTimeoutId = null;

    function clearFallback() {
      if (fallbackTimeoutId !== null) {
        clearTimeout(fallbackTimeoutId);
        fallbackTimeoutId = null;
      }
    }

    const percentEl = el.querySelector('.solo-preloader__percent');
    const barFillEl = el.querySelector('.solo-preloader__bar-fill');
    const barPercentEl = el.querySelector('.solo-preloader__bar-percent');
    const hasProgress = percentEl || barFillEl;
    let percentIntervalId = null;

    function stopPercent() {
      if (percentIntervalId !== null) {
        clearInterval(percentIntervalId);
        percentIntervalId = null;
      }
    }

    function setPercent(value) {
      const v = Math.min(100, Math.round(value));
      if (percentEl) {
        percentEl.textContent = `${v}%`;
      }
      if (barFillEl) {
        barFillEl.style.width = `${v}%`;
      }
      if (barPercentEl) {
        barPercentEl.textContent = `${v}%`;
      }
    }

    function doHide() {
      clearFallback();
      stopPercent();
      window.removeEventListener('load', doHide);
      document.removeEventListener('DOMContentLoaded', doHide);
      setPercent(100);
      hidePreloader(el, transitionDelay);
    }

    if (forceShow) {
      if (hasProgress) {
        const start = Date.now();
        percentIntervalId = setInterval(function () {
          const elapsed = (Date.now() - start) / FORCE_SHOW_TIMEOUT_MS;
          setPercent(elapsed * 100);
          if (elapsed >= 1) stopPercent();
        }, 100);
      }

      fallbackTimeoutId = window.setTimeout(function () {
        clearFallback();
        stopPercent();
        setPercent(100);
        hidePreloader(el, transitionDelay);
      }, FORCE_SHOW_TIMEOUT_MS);

      return;
    }

    if (
      document.readyState === 'complete' ||
      (hideOn === 'dom_ready' && document.readyState === 'interactive')
    ) {
      if (hasProgress) setPercent(0);
      hidePreloader(el, transitionDelay);
      return;
    }

    if (hasProgress) {
      setPercent(0);
      const start = Date.now();

      percentIntervalId = setInterval(function () {
        const elapsed = (Date.now() - start) / maxDisplayMs;
        setPercent(Math.min(99, elapsed * 95));
      }, 80);
    }

    if (hideOn === 'dom_ready') {
      document.addEventListener('DOMContentLoaded', doHide);
    } else {
      window.addEventListener('load', doHide);
    }
    fallbackTimeoutId = window.setTimeout(doHide, maxDisplayMs);
  }

  Drupal.behaviors.soloPreloader = {
    attach(context) {
      once('solo-preloader', 'body', context).forEach(run);
    },
  };
})(Drupal, once);
