<?php

declare(strict_types=1);

namespace Drupal\Tests\solo\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tests that solo-host-overrides.css keeps the 1.x order of its sources.
 *
 * In 1.x w3.css loaded before every Solo file (weight -202), so Solo's own
 * rules won at equal specificity: headings in rem that shrink on small
 * screens, focus outlines, form fonts. In 2.0.0 the w3.css section sat last
 * in this file, so its fixed px headings (h1 36px, h3 24px ...) beat Solo's.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group solo
 */
#[Group('solo')]
class HostOverridesOrderTest extends TestCase {

  /**
   * The w3.css section is the first source section of the file.
   */
  public function testW3cssSectionComesFirst(): void {
    $css = file_get_contents(dirname(__DIR__, 3) . '/css/base/solo-host-overrides.css');
    $this->assertIsString($css);
    preg_match_all('#/\* ==== from (\S+) ==== \*/#', $css, $m);
    $this->assertGreaterThan(10, count($m[1]), 'The file lists its source sections.');
    $this->assertSame('css/w3-css/w3.css', $m[1][0], 'The w3.css section must come first, as w3.css loaded before every Solo file in 1.x.');
    $this->assertSame(1, count(array_keys($m[1], 'css/w3-css/w3.css')), 'One w3.css section.');
  }

  /**
   * Solo's rem heading sizes come after the w3.css px heading sizes.
   */
  public function testSoloHeadingSizesWinOverW3css(): void {
    $css = (string) file_get_contents(dirname(__DIR__, 3) . '/css/base/solo-host-overrides.css');
    foreach (['h1' => '36px', 'h3' => '24px'] as $tag => $px) {
      $w3 = strpos($css, ":where(.solo-page) $tag {\n  font-size: $px;");
      $solo = strpos($css, ":where(.solo-page) $tag {\n  font-size: var(--solo-px");
      $this->assertIsInt($w3, "w3.css $tag rule found.");
      $this->assertIsInt($solo, "Solo $tag rule found.");
      $this->assertLessThan($solo, $w3, "The Solo $tag size (rem) must come after the w3.css $tag size ($px).");
    }
  }

}
