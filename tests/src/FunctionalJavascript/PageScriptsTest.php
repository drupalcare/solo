<?php

declare(strict_types=1);

namespace Drupal\Tests\solo\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The preloader, the click menu and the region classes in a real browser.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group solo
 */
#[Group('solo')]
#[RunTestsInSeparateProcesses]
class PageScriptsTest extends WebDriverTestBase {

  /**
   * {@inheritdoc}
   *
   * Core installs the default theme before $modules, and Solo 2 depends on
   * Solo Utilities, so Solo is installed and made default in setUp().
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'node',
    'block',
    'user',
    'views',
    'menu_link_content',
    'menu_ui',
    'solo_utilities',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->container->get('theme_installer')->install(['solo']);
    $this->config('system.theme')->set('default', 'solo')->save();
    $this->getSession()->resizeWindow(1600, 900);
  }

  /**
   * The preloader goes away when a click or submit does not leave the page.
   */
  public function testPreloaderDoesNotStayOnThePage(): void {
    $this->config('solo.settings')
      ->set('preloader.enabled', TRUE)
      // Far longer than the checks wait, so the limit cannot pass them.
      ->set('preloader.max_display_seconds', 60)
      ->save();
    $covered = "getComputedStyle(document.getElementById('solo-preloader')).visibility === 'visible'";
    $actions = [
      'same page, full path and fragment' => "const a = document.createElement('a'); a.href = location.pathname + '#main-content'; document.body.append(a); a.click();",
      'link cancelled by another handler' => "const a = document.createElement('a'); a.href = '/user/login'; a.onclick = (e) => e.preventDefault(); document.body.append(a); a.click();",
      'form submit cancelled by script' => "const f = document.createElement('form'); f.onsubmit = (e) => e.preventDefault(); document.body.append(f); f.requestSubmit();",
      'link with the download attribute' => "const a = document.createElement('a'); a.href = '/robots.txt'; a.download = ''; document.body.append(a); a.click();",
      'form that opens in a frame' => "document.body.insertAdjacentHTML('beforeend', '<iframe name=\"other\"></iframe><form action=\"/user/login\" target=\"other\"><button></button></form>'); document.body.lastElementChild.requestSubmit();",
      'button that opens in a frame' => "document.body.insertAdjacentHTML('beforeend', '<iframe name=\"other\"></iframe><form action=\"/user/login\"><button formtarget=\"other\"></button></form>'); document.body.lastElementChild.querySelector('button').click();",
      'form that opens the mail program' => "document.body.insertAdjacentHTML('beforeend', '<form action=\"mailto:a@example.com\"></form>'); document.body.lastElementChild.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));",
      'form with the ignore attribute' => "document.body.insertAdjacentHTML('beforeend', '<form action=\"/user/login\" data-solo-preloader-ignore></form>'); document.body.lastElementChild.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));",
      'form that closes a dialog' => "document.body.insertAdjacentHTML('beforeend', '<dialog open><form method=\"dialog\"><button></button></form></dialog>'); document.body.lastElementChild.querySelector('button').click();",
      'return with the Back button' => "document.body.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })); window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }));",
    ];
    foreach ($actions as $case => $script) {
      $this->drupalGet('<front>');
      $this->assertJsCondition("!($covered)");
      $this->getSession()->executeScript("(() => { $script })()");
      $this->assertJsCondition("!($covered)", 1000, $case);
      $this->assertJsCondition("!document.documentElement.classList.contains('solo-preloader-active')", 1000, $case);
      $this->getSession()->wait(100);
      $this->assertFalse($this->getSession()->evaluateScript("!!document.querySelector('body > [inert]')"), $case);
    }

    // Control: a link to another page shows it at once.
    $this->drupalGet('<front>');
    $this->assertJsCondition("!($covered)");
    $shown = $this->getSession()->evaluateScript("(() => { const a = document.createElement('a'); a.href = '/user/login'; document.body.append(a); a.click(); return $covered; })()");
    $this->assertTrue($shown);

    // A submit nothing cancels, on a page that stays, as with a download: the
    // overlay ends after the maximum display time.
    $this->config('solo.settings')->set('preloader.max_display_seconds', 3)->save();
    $this->drupalGet('<front>');
    $this->assertJsCondition("!($covered)");
    $this->getSession()->executeScript("document.body.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));");
    $this->getSession()->wait(1000);
    $this->assertTrue($this->getSession()->evaluateScript($covered));
    // The keyboard cannot reach what the overlay hides.
    $inert = "document.querySelectorAll('body > [inert]').length > 0";
    $this->assertTrue($this->getSession()->evaluateScript($inert));
    $this->assertJsCondition("!($covered)", 6000);
    $this->assertFalse($this->getSession()->evaluateScript($inert));

    // Escape closes it at once.
    $this->assertJsCondition("!document.documentElement.classList.contains('solo-preloader-active')");
    $this->getSession()->executeScript("document.body.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));");
    $this->assertJsCondition($inert);
    $this->getSession()->executeScript("document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));");
    $this->assertFalse($this->getSession()->evaluateScript($covered));
    $this->assertFalse($this->getSession()->evaluateScript($inert));
  }

  /**
   * A menu button is set up once, and a closed one is not written to.
   */
  public function testMenuButtonsAreNotTouchedTwice(): void {
    $this->placeClickMenu();
    $this->drupalGet('<front>');
    $toggler = '.solo-menu--responsive-click .solo-menu-tree__toggler';
    // Without a closed submenu button the counts below would prove nothing.
    $button = $this->assertSession()->waitForElementVisible('css', $toggler);
    $this->assertNotNull($button);
    $hamburger = "document.querySelector('.solo-menu-main--mobile button')";
    $this->assertJsCondition("$hamburger !== null && $hamburger.dataset.once.includes('solo-menu-hamburger-init')");

    // Content without a menu, added while the page loads, looks again at the
    // load event. Control: a button nobody has set up yet is found then.
    $added = $this->getSession()->evaluateScript("(() => { const added = { first: 0, late: 0 }; const spy = (b, key) => { const add = b.addEventListener; b.addEventListener = function (...args) { if (args[0] === 'click') added[key] += 1; return add.apply(this, args); }; }; spy($hamburger, 'first'); const e = document.createElement('div'); document.body.append(e); Object.defineProperty(document, 'readyState', { configurable: true, value: 'interactive' }); Drupal.attachBehaviors(e); delete document.readyState; const late = document.createElement('div'); late.className = 'solo-menu-main--mobile'; late.innerHTML = '<button type=\"button\" aria-expanded=\"false\"></button>'; document.body.append(late); spy(late.firstChild, 'late'); window.dispatchEvent(new Event('load')); late.remove(); return added; })()");
    $this->assertSame(['first' => 0, 'late' => 1], $added);

    $this->getSession()->executeScript("window.soloCalls = 0; const state = Drupal.solo.menuState; const set = state.setExpanded; state.setExpanded = function (...args) { window.soloCalls += 1; return set.apply(this, args); };");
    $click_outside = "document.getElementById('main-content').click()";
    $this->assertSame('false', $button->getAttribute('aria-expanded'));
    $this->getSession()->executeScript($click_outside);
    $this->getSession()->wait(1000);
    $this->assertSame(0, $this->getSession()->evaluateScript('window.soloCalls'));

    // Control: an open menu is written to exactly once.
    $button->click();
    $this->assertJsCondition("document.querySelector('$toggler').getAttribute('aria-expanded') === 'true'");
    $this->getSession()->wait(1000);
    $this->getSession()->executeScript("window.soloCalls = 0; $click_outside");
    $this->assertJsCondition("document.querySelector('$toggler').getAttribute('aria-expanded') === 'false'");
    $this->getSession()->wait(1000);
    $this->assertSame(1, $this->getSession()->evaluateScript('window.soloCalls'));
  }

  /**
   * A click outside an open click menu sets its button back to closed.
   */
  public function testClickOutsideClosesTheMenuState(): void {
    $this->placeClickMenu();
    $this->drupalGet('<front>');

    $selector = '.solo-menu--responsive-click .solo-menu-tree__toggler';
    $button = $this->assertSession()->waitForElementVisible('css', $selector);
    $this->assertNotNull($button);
    $expanded = fn (string $value): string => "document.querySelector('$selector').getAttribute('aria-expanded') === '$value'";
    $list = "document.querySelector('$selector').nextElementSibling";

    // Control: the button opens and closes the menu.
    $button->click();
    $this->assertJsCondition($expanded('true'));
    $this->assertJsCondition("!Drupal.solo.animationQueue.has($list.id || $list.className)");
    // The script ignores a second click for half a second.
    $this->getSession()->wait(700);
    $button->click();
    $this->assertJsCondition($expanded('false'));
    $this->getSession()->wait(1000);

    $button->click();
    $this->assertJsCondition($expanded('true'));
    $this->getSession()->wait(1000);
    $this->getSession()->executeScript("document.getElementById('main-content').click()");
    $this->assertJsCondition("$list.getAttribute('aria-hidden') === 'true'");
    $this->assertJsCondition($expanded('false'));
  }

  /**
   * Region classes follow a resize after Ajax removed an unrelated element.
   */
  public function testRegionClassesAfterUnrelatedDetach(): void {
    $this->drupalPlaceBlock('system_powered_by_block', ['region' => 'content']);
    $this->drupalGet('<front>');
    $region = "document.querySelector('.solo-region-box__inner')";
    $this->assertJsCondition("$region !== null");
    $resize = fn (int $width): string => "(() => { const r = $region; r.style.boxSizing = 'border-box'; r.style.width = r.style.minWidth = r.style.maxWidth = '{$width}px'; window.dispatchEvent(new Event('resize')); })()";

    // Control: the class follows the width.
    $this->getSession()->executeScript($resize(300));
    $this->assertJsCondition("$region.classList.contains('solo-is-region-xs')");
    $this->getSession()->executeScript($resize(700));
    $this->assertJsCondition("$region.classList.contains('solo-is-region-m')");

    $this->getSession()->executeScript("const e = document.createElement('div'); document.body.append(e); Drupal.attachBehaviors(e); Drupal.detachBehaviors(e); e.remove();");
    $this->getSession()->executeScript($resize(300));
    $this->assertJsCondition("$region.classList.contains('solo-is-region-xs')");
  }

  /**
   * Places the main menu, one parent and one child, with the click template.
   */
  private function placeClickMenu(): void {
    $links = $this->container->get('entity_type.manager')->getStorage('menu_link_content');
    $parent = $links->create([
      'title' => 'Parent',
      'link' => ['uri' => 'route:<nolink>'],
      'menu_name' => 'main',
      'expanded' => TRUE,
    ]);
    $parent->save();
    $links->create([
      'title' => 'Child',
      'link' => ['uri' => 'internal:/user/login'],
      'menu_name' => 'main',
      'parent' => 'menu_link_content:' . $parent->uuid(),
    ])->save();
    $this->config('solo.settings')->set('menus.template_assignments.main', [
      'template' => 'menu--responsive-menu-template-click.html.twig',
      'menu_name' => '',
      'menu_id' => 'main',
    ])->save();
    $this->drupalPlaceBlock('system_menu_block:main', ['region' => 'bottom_first']);
  }

}
