<?php

declare(strict_types=1);

namespace Drupal\Tests\solo\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the page title size and font rules stay outside the layers.
 *
 * Issue #3648164: the page title is an h1, and solo-host-overrides.css sizes
 * every h1 with unlayered :where(.solo-page) h1 rules. An unlayered rule beats
 * any @layer, so in 2.0.0 the default size, the "page title font size"
 * settings and the page title Google font never reached the title.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group solo
 */
#[Group('solo')]
class PageTitleUnlayeredTest extends TestCase {

  /**
   * Properties of the page title that an unlayered h1 rule also sets.
   */
  private const PROPERTIES = ['font-size', 'font-family'];

  /**
   * Every page title size or font rule is unlayered, in every file with one.
   */
  public function testPageTitleRulesAreUnlayered(): void {
    $root = dirname(__DIR__, 3);
    $expected = [
      'css/components/solo-page-title.css' => 5,
    ];
    foreach (glob($root . '/css/breakpoints/solo-page-sb-*.css') ?: [] as $file) {
      $expected[substr($file, strlen($root) + 1)] = 10;
    }
    foreach (glob($root . '/fonts/css/site-name/*.css') ?: [] as $file) {
      $expected[substr($file, strlen($root) + 1)] = 1;
    }
    $this->assertCount(31, $expected, 'One page title file, five breakpoint files and 25 site name font files.');

    foreach ($expected as $path => $count) {
      $raw = file_get_contents($root . '/' . $path);
      $this->assertIsString($raw, $path);
      $found = 0;
      foreach ($this->rules((string) preg_replace('#/\*.*?\*/#s', '', $raw)) as [$selector, $body, $layered]) {
        if (!$this->targetsTitle($selector) || !$this->setsProperty($body)) {
          continue;
        }
        $found++;
        $this->assertFalse($layered, "$path: '$selector' sets the page title size or font inside an @layer, where the unlayered :where(.solo-page) h1 rules beat it (#3648164).");
      }
      $this->assertSame($count, $found, "$path: page title size or font rules found.");
    }
  }

  /**
   * Lists the style rules of a stylesheet with whether each is in a layer.
   *
   * @return list<array{0: string, 1: string, 2: bool}>
   *   Selector, declarations and layered flag of each rule.
   */
  private function rules(string $css, bool $layered = FALSE): array {
    $rules = [];
    $offset = 0;
    $length = strlen($css);
    while (preg_match('/([^{};]*)\{/', $css, $m, PREG_OFFSET_CAPTURE, $offset)) {
      $prelude = trim((string) preg_replace('/\s+/', ' ', $m[1][0]));
      $start = $m[0][1] + strlen($m[0][0]);
      $depth = 1;
      $end = $start;
      while ($depth > 0 && $end < $length) {
        $depth += match ($css[$end]) {
          '{' => 1,
          '}' => -1,
          default => 0,
        };
        $end++;
      }
      $body = substr($css, $start, $end - $start - 1);
      if (str_starts_with($prelude, '@layer')) {
        $rules = array_merge($rules, $this->rules($body, TRUE));
      }
      elseif (str_starts_with($prelude, '@media') || str_starts_with($prelude, '@supports')) {
        $rules = array_merge($rules, $this->rules($body, $layered));
      }
      elseif (!str_starts_with($prelude, '@')) {
        $rules[] = [$prelude, $body, $layered];
      }
      $offset = $end;
    }
    return $rules;
  }

  /**
   * Whether a selector list has a selector whose subject is the page title.
   */
  private function targetsTitle(string $list): bool {
    foreach (explode(',', $list) as $selector) {
      if (preg_match('/\.solo-page-title__text$/', trim($selector))) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * Whether the declarations set one of the checked properties.
   */
  private function setsProperty(string $body): bool {
    foreach (self::PROPERTIES as $property) {
      if (preg_match('/(^|;)\s*' . preg_quote($property, '/') . '\s*:/', $body)) {
        return TRUE;
      }
    }
    return FALSE;
  }

}
