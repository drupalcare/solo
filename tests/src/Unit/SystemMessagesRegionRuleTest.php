<?php

declare(strict_types=1);

namespace Drupal\Tests\solo\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the System Messages region hides only when it holds no content.
 *
 * Issue #3648009: in 2.0.0 the rule hid the region unless it held a .messages
 * element, so any other block placed there (a View) was hidden. Measured on a
 * local Solo 2 site: the View block was in the page and the region had
 * display none.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group solo
 */
#[Group('solo')]
class SystemMessagesRegionRuleTest extends TestCase {

  /**
   * The wrappers core's messages block prints when it shows no message.
   */
  private const MESSAGE_WRAPPERS = [
    '[data-drupal-messages-fallback]',
    '[data-drupal-messages]',
    '[data-big-pipe-placeholder-id]',
  ];

  /**
   * Every rule that hides the region keeps it visible for any other block.
   */
  public function testHideRuleKeepsOtherBlocksVisible(): void {
    $raw = file_get_contents(dirname(__DIR__, 3) . '/css/components/solo-status-messages.css');
    $this->assertIsString($raw);
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $raw);
    preg_match_all('#([^{}]+)\{\s*display:\s*none;?\s*\}#', $css, $m);
    $selectors = [];
    foreach ($m[1] as $group) {
      foreach ($this->splitList($group) as $selector) {
        if (preg_match('/^\.solo-(status|system)-messages:not\(/', trim($selector))) {
          $selectors[] = (string) preg_replace('/\s+/', ' ', trim($selector));
        }
      }
    }
    $this->assertCount(2, $selectors, 'The new and the deprecated region class each have one hide rule.');
    foreach ($selectors as $selector) {
      $this->assertStringContainsString('.solo-inner > :not(', $selector,
        "$selector must not hide the region while it holds a block other than core's messages block (#3648009).");
      foreach (self::MESSAGE_WRAPPERS as $wrapper) {
        $this->assertStringContainsString($wrapper, $selector,
          "$selector must treat $wrapper as an empty messages block.");
      }
    }
  }

  /**
   * Splits a selector list on its top-level commas.
   *
   * @return list<string>
   *   The selectors.
   */
  private function splitList(string $list): array {
    $parts = [];
    $depth = 0;
    $current = '';
    foreach (str_split($list) as $char) {
      $depth += match ($char) {
        '(' => 1,
        ')' => -1,
        default => 0,
      };
      if ($char === ',' && $depth === 0) {
        $parts[] = $current;
        $current = '';
        continue;
      }
      $current .= $char;
    }
    $parts[] = $current;
    return $parts;
  }

}
