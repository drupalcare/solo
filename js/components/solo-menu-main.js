/**
 * @file
 * Solo - Optimized version with state manager integration
 *
 * Filename:     solo-menu-main.js
 * Website:      https://www.flashwebcenter.com
 * Developer:    Alaa Haddad https://www.alaahaddad.com.
 *
 * @param {Object} Drupal
 *   The Drupal JavaScript API object.
 * @param {Object} drupalSettings
 *   Settings passed from the server to the page.
 * @param {Function} once
 *   The core once() helper, so each element is processed once.
 */
((Drupal, drupalSettings, once) => {
  // Component name for state manager
  const COMPONENT_NAME = 'scripts';

  // Register component with state manager
  if (Drupal.solo.menuState) {
    Drupal.solo.menuState.registerComponent(COMPONENT_NAME, {
      name: 'Solo Menu Scripts',
      version: '1.0',
    });
  }

  // Deprecated in 2.0, still supported: the old behavior name
  // globalMenu reads and writes Drupal.behaviors.soloMenuMain.
  // It is not enumerable, so Drupal.attachBehaviors() runs it once.
  if (!Object.prototype.hasOwnProperty.call(Drupal.behaviors, 'globalMenu')) {
    Object.defineProperty(Drupal.behaviors, 'globalMenu', {
      configurable: true,
      get: () => Drupal.behaviors.soloMenuMain,
      set: (value) => {
        Drupal.behaviors.soloMenuMain = value;
      },
    });
  }

  // The height of a top admin bar, which solo-admin-offset.js writes as
  // --solo-offset-top (#3648184); 0 when there is none or the script is not
  // attached (visitors).
  const adminOffset = () =>
    parseFloat(
      window
        .getComputedStyle(document.documentElement)
        .getPropertyValue('--solo-offset-top'),
    ) || 0;

  Drupal.behaviors.soloMenuMain = {
    attach(context, settings) {
      // Use once to prevent duplicate processing
      const menus = once('solo-menu-main', '#solo-primary-menu', context);

      menus.forEach((mainNavigation) => {
        // Check for required navigation structure
        if (
          !mainNavigation.querySelector('.solo-inner .solo-menu-tree__menubar')
        ) {
          return;
        }

        // Sticky navigation. The menu sticks below a top admin bar.
        const root = document.documentElement;

        // Where the menu's top sits in the page when it is not stuck. Measured
        // with the class off, so a stuck menu never reports its stuck spot.
        const naturalTop = () => {
          const stuck = mainNavigation.classList.contains('solo-sticky');
          if (stuck) {
            mainNavigation.classList.remove('solo-sticky');
          }
          const top =
            mainNavigation.getBoundingClientRect().top + window.scrollY;
          if (stuck) {
            mainNavigation.classList.add('solo-sticky');
          }
          return top;
        };

        let offset = adminOffset();
        let origOffsetY = naturalTop();
        let scrollTicking = false;

        const applySticky = () => {
          mainNavigation.classList.toggle(
            'solo-sticky',
            window.scrollY > origOffsetY - offset,
          );
        };

        // Keeps a focused item or an anchor target clear of the stuck menu
        // and the admin bar (WCAG 2.4.11), as the root's scroll padding. It
        // is written inline: element resets in other modules cannot undo it,
        // and core Toolbar writes the same property inline with only its own
        // height, so it is written again after core (see the jQuery event
        // below). The menu's height is capped at half the window, so an open
        // mobile menu does not push focus away.
        const updateScrollPadding = () => {
          const height = Math.min(
            mainNavigation.getBoundingClientRect().height,
            window.innerHeight / 2,
          );
          root.style.scrollPaddingTop = `${Math.ceil(offset + height)}px`;
        };

        // Measures again when the layout moved: a resize, or the admin bar
        // changed height (core Toolbar also pads the body then).
        const remeasure = () => {
          offset = adminOffset();
          origOffsetY = naturalTop();
          applySticky();
          updateScrollPadding();
        };

        // Optimized scroll handler with RAF throttling
        const handleScroll = () => {
          if (!scrollTicking) {
            window.requestAnimationFrame(() => {
              applySticky();
              scrollTicking = false;
            });
            scrollTicking = true;
          }
        };

        // Use state manager for resize handling if available
        if (Drupal.solo.menuState) {
          Drupal.solo.menuState.addResizeHandler(
            COMPONENT_NAME,
            remeasure,
            250,
          );
        } else {
          // Fallback to traditional resize handler
          let resizeTimeout;
          const handleResize = () => {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(remeasure, 250);
          };

          mainNavigation._soloResizeHandler = handleResize;
          window.addEventListener('resize', handleResize);
        }

        document.addEventListener('solo:offset-top', remeasure);
        // Core Toolbar rewrites the root's scroll padding when the offset
        // changes; this runs one frame after it. jQuery only when the page
        // already has it; it is never added.
        const afterCore = () =>
          window.requestAnimationFrame(updateScrollPadding);
        if (window.jQuery) {
          window.jQuery(document).on('drupalViewportOffsetChange', afterCore);
        }
        updateScrollPadding();
        applySticky();

        // Store handlers for potential cleanup
        mainNavigation._soloHandlers = {
          scroll: handleScroll,
          offset: remeasure,
          core: afterCore,
        };

        // Attach scroll event listener
        window.addEventListener('scroll', handleScroll, { passive: true });
      });

      // Apply background colors to submenus (only process new elements)
      const submenus = once(
        'solo-submenu-bg',
        '.solo-inner nav .solo-menu-tree__menubar ul',
        context,
      );

      submenus.forEach((submenu) => {
        const closestParent = submenu.closest(
          '.solo-page > div, .solo-page > header',
        );
        if (closestParent) {
          const bgColor =
            window.getComputedStyle(closestParent).backgroundColor;
          submenu.style.backgroundColor = bgColor || 'transparent';
        }
      });
    },

    detach(context, settings, trigger) {
      if (trigger === 'unload') {
        // Only a menu that leaves with this context is cleaned up.
        const menus = once
          .find('solo-menu-main')
          .filter((mainNavigation) => context.contains(mainNavigation));

        menus.forEach((mainNavigation) => {
          if (mainNavigation._soloHandlers?.scroll) {
            window.removeEventListener(
              'scroll',
              mainNavigation._soloHandlers.scroll,
            );
            delete mainNavigation._soloHandlers.scroll;
          }
          if (mainNavigation._soloHandlers?.offset) {
            document.removeEventListener(
              'solo:offset-top',
              mainNavigation._soloHandlers.offset,
            );
            delete mainNavigation._soloHandlers.offset;
          }
          if (mainNavigation._soloHandlers?.core && window.jQuery) {
            window
              .jQuery(document)
              .off(
                'drupalViewportOffsetChange',
                mainNavigation._soloHandlers.core,
              );
            delete mainNavigation._soloHandlers.core;
          }

          // Clean up resize handler if not using state manager
          if (mainNavigation._soloResizeHandler && !Drupal.solo.menuState) {
            window.removeEventListener(
              'resize',
              mainNavigation._soloResizeHandler,
            );
            delete mainNavigation._soloResizeHandler;
          }
        });

        // Without the menu, anchors only have to clear the admin bar.
        if (menus.length > 0) {
          const offset = adminOffset();
          document.documentElement.style.scrollPaddingTop = offset
            ? `${Math.ceil(offset)}px`
            : '';
        }

        // Unregister from state manager
        if (menus.length > 0 && Drupal.solo.menuState) {
          Drupal.solo.menuState.unregisterComponent(COMPONENT_NAME);
        }
      }
    },
  };
})(Drupal, drupalSettings, once);
