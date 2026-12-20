<?php

declare(strict_types=1);

namespace Drupal\Tests\solo\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the sticky main menu sits below a top admin bar.
 *
 * Issue #3648184: logged in with core Navigation and Gin's top bar, the menu
 * stuck at the top of the window, under the admin bar. The bar's height is
 * measured by solo-admin-offset.js and published as --solo-offset-top; Gin's
 * fixed 54px --drupal-displace-offset-top is not read.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group solo
 */
#[Group('solo')]
class StickyMenuAdminBarTest extends TestCase {

  /**
   * Reads a theme file.
   */
  private function read(string $path): string {
    return (string) file_get_contents(dirname(__DIR__, 3) . '/' . $path);
  }

  /**
   * The solo-sticky rule sticks below --solo-offset-top, never core's value.
   */
  public function testStickyRuleUsesSoloOffset(): void {
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $this->read('css/base/solo-global.css'));
    $this->assertSame(1, preg_match('/\.solo-sticky\s*\{([^}]*)\}/', $css, $match), 'The solo-sticky rule exists.');
    $this->assertStringContainsString('inset-block-start: var(--solo-offset-top, 0);', $match[1]);
    $this->assertStringNotContainsString('--drupal-displace-offset-top', $css);
  }

  /**
   * The open sticky menu fits the window below the bar at every breakpoint.
   */
  public function testMobileMaxHeightSubtractsOffset(): void {
    foreach ([576, 768, 992, 1200, 1400] as $width) {
      $css = $this->read("css/breakpoints/solo-menu-mn-$width.css");
      $this->assertSame(1, preg_match('/\.solo-primary-menu\.solo-sticky\s*\{([^}]*)\}/', $css, $match), "The sticky rule exists at $width.");
      $this->assertStringContainsString('max-height: calc(100dvh - var(--solo-offset-top, 0px));', $match[1], "Width $width.");
    }
  }

  /**
   * The measuring script stops without a bar and never reads core's value.
   */
  public function testOffsetScriptContract(): void {
    $js = $this->read('js/components/solo-admin-offset.js');
    $this->assertStringContainsString("if (!document.querySelector(BAR_SELECTOR)) {\n        return;\n      }", $js, 'No bar: the script stops.');
    $this->assertStringContainsString("const PROPERTY = '--solo-offset-top';", $js);
    $this->assertStringContainsString("'[data-offset-top]'", $js);
    $this->assertStringContainsString("'[data-drupal-admin-styles].top-bar'", $js);
    $this->assertStringContainsString("window.jQuery(document).on('drupalViewportOffsetChange', schedule);", $js);
    $this->assertStringNotContainsString("getPropertyValue('--drupal-displace-offset-top')", $js);
  }

  /**
   * The menu script sticks at the offset and measures again when it changes.
   */
  public function testMenuScriptUsesOffset(): void {
    $js = $this->read('js/components/solo-menu-main.js');
    $this->assertStringContainsString('window.scrollY > origOffsetY - offset', $js);
    $this->assertStringContainsString("document.addEventListener('solo:offset-top', remeasure);", $js);
    $this->assertStringContainsString('root.style.scrollPaddingTop = `${Math.ceil(offset + height)}px`;', $js);
  }

  /**
   * The library is declared and its file exists.
   */
  public function testLibraryIsDeclared(): void {
    $data = json_decode($this->read('libraries/solo-components.json'), TRUE);
    $ids = array_column($data['libraries'], 'js', 'id');
    $this->assertSame(['js/components/solo-admin-offset.js'], $ids['component-admin-offset'] ?? NULL);
    $this->assertFileExists(dirname(__DIR__, 3) . '/js/components/solo-admin-offset.js');
  }

}
