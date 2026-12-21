<?php

declare(strict_types=1);

namespace Drupal\Tests\solo\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tests the solo-views-row-*-border and solo-block-*-border classes.
 *
 * Issue #3648132 asked for lines between nodes and between blocks.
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
   * The row rules target only direct rows of the view content, in the layer.
   */
  public function testRuleTargetsUnformattedRowsOnly(): void {
    $css = (string) file_get_contents(dirname(__DIR__, 3) . '/css/base/solo-global.css');
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
    $rules = [
      'border-block-start' => ':where(.solo-views-row-top-border:not(.solo-page) :is(.view-content, .view-grouping-content)) > .views-row',
      'border-block-end' => ':where(.solo-views-row-bottom-border:not(.solo-page) :is(.view-content, .view-grouping-content)) > .views-row',
    ];
    foreach ($rules as $property => $selector) {
      $at = strpos($css, $selector);
      $this->assertIsInt($at, "The $property row rule exists with its child combinator.");
      $open = (int) strpos($css, '{', $at);
      $body = substr($css, $open, (int) strpos($css, '}', $open) - $open);
      $this->assertStringContainsString($property . ':', $body, "The row rule draws $property.");
      $layer = strrpos(substr($css, 0, $at), '@layer solo.utilities');
      $this->assertIsInt($layer, 'A solo.utilities layer comes before the rule.');
      $between = substr($css, $layer, $at - $layer);
      $this->assertGreaterThan(0, substr_count($between, '{') - substr_count($between, '}'), 'The rule sits inside the utilities layer block.');
    }
    $this->assertStringNotContainsString('solo-views-row-border', $css, 'The unreleased single row class is gone.');
  }

  /**
   * The block line classes draw on every block of the region they are set on.
   *
   * They match core's block id, not .solo-block, so menu blocks (a nav without
   * .solo-block) get the line too. The class works on a container and on the
   * region's own inner element, never on the page wrapper (.solo-page), where
   * it would reach the header and system messages (#3648132).
   */
  public function testBlockLineClassesCoverEveryRegionBlock(): void {
    $css = (string) file_get_contents(dirname(__DIR__, 3) . '/css/base/solo-global.css');
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
    $rules = [
      'border-block-start' => ':where(.solo-block-top-border:not(.solo-page), .solo-block-top-border:not(.solo-page) :is(.solo-inner, .solo-region-box__inner)) > [id^="block-"]',
      'border-block-end' => ':where(.solo-block-bottom-border:not(.solo-page), .solo-block-bottom-border:not(.solo-page) :is(.solo-inner, .solo-region-box__inner)) > [id^="block-"]',
    ];
    foreach ($rules as $property => $selector) {
      $at = strpos($css, $selector);
      $this->assertIsInt($at, "The rule for $property exists.");
      $open = (int) strpos($css, '{', $at);
      $body = substr($css, $open, (int) strpos($css, '}', $open) - $open);
      $this->assertStringContainsString($property . ':', $body, "The rule draws $property.");
      $layer = strrpos(substr($css, 0, $at), '@layer solo.utilities');
      $this->assertIsInt($layer, 'A solo.utilities layer comes before the rule.');
      $between = substr($css, $layer, $at - $layer);
      $this->assertGreaterThan(0, substr_count($between, '{') - substr_count($between, '}'), 'The rule sits inside the utilities layer block.');
    }
    $this->assertStringNotContainsString('solo-sidebar-block-border', $css, 'The unreleased sidebar-only class is gone.');
    $this->assertDoesNotMatchRegularExpression('/\\.solo-(block|views-row)-(top|bottom)-border(?!:not\\(\\.solo-page\\))/', $css, 'No line class selector reaches the page wrapper.');
  }

}
