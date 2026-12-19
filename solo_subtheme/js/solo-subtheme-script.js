/**
 * @file
 * This file is to add any custom js for the Solo Sub-theme.
 *
 * @param {Object} Drupal
 *   The Drupal JavaScript API object.
 * @param {Object} drupalSettings
 *   Settings passed from the server to the page.
 * @param {Function} once
 *   The core once() helper, so each element is processed once.
 */

((Drupal, drupalSettings, once) => {
  Drupal.behaviors.soloSubTheme = {
    attach: (context, settings) => {
      // your code here.
    },
  };
})(Drupal, drupalSettings, once);
