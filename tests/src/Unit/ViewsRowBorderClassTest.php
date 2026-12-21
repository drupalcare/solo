<?php

declare(strict_types=1);

namespace Drupal\Tests\solo\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tests the solo-views-row-border and solo-sidebar-block-border classes.
 *
 * Issue #3648132 asked for lines between nodes and between sidebar blocks.
 *
 * The class draws a line between the rows of a View with the Unformatted
 * list style only. Grid rows also carry views-row, but one level deeper, so
 * the rule must keep the child combinator on the view content.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group solo
 */
#[Group('solo')]
class ViewsRowBorderClassTest extends TestCase {

  /**
   * The rule targets only direct rows of the view content, in the layer.
   */
  public function testRuleTargetsUnformattedRowsOnly(): void {
    $css = (string) file_get_contents(dirname(__DIR__, 3) . '/css/base/solo-global.css');
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
    $selector = ':where(.solo-views-row-border) :is(.view-content, .view-grouping-content) > .views-row:where(:not(:last-child))';
    $at = strpos($css, $selector);
    $this->assertIsInt($at, 'The solo-views-row-border rule exists with its child combinator.');
    $layer = strrpos(substr($css, 0, $at), '@layer solo.utilities');
    $this->assertIsInt($layer, 'A solo.utilities layer comes before the rule.');
    $between = substr($css, $layer, $at - $layer);
    $this->assertGreaterThan(0, substr_count($between, '{') - substr_count($between, '}'), 'The rule sits inside the utilities layer block.');
    $this->assertSame(1, substr_count($css, '.solo-views-row-border'), 'One rule uses the class.');
  }

  /**
   * The sidebar block rule targets every block after a block, in the sidebars.
   *
   * It matches core's block id, not .solo-block, so menu blocks (a nav without
   * .solo-block) get the line and do not break it for the next block.
   */
  public function testSidebarBlockRuleTargetsSidebarsOnly(): void {
    $css = (string) file_get_contents(dirname(__DIR__, 3) . '/css/base/solo-global.css');
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
    $selector = ':where(.solo-sidebar-block-border :is(.solo-region-box__inner--sidebar-first, .solo-region-box__inner--sidebar-second) > [id^="block-"]) ~ [id^="block-"]';
    $at = strpos($css, $selector);
    $this->assertIsInt($at, 'The solo-sidebar-block-border rule exists for the two sidebars only.');
    $layer = strrpos(substr($css, 0, $at), '@layer solo.utilities');
    $this->assertIsInt($layer, 'A solo.utilities layer comes before the rule.');
    $between = substr($css, $layer, $at - $layer);
    $this->assertGreaterThan(0, substr_count($between, '{') - substr_count($between, '}'), 'The rule sits inside the utilities layer block.');
    $this->assertSame(1, substr_count($css, '.solo-sidebar-block-border'), 'One rule uses the class.');
  }

}
