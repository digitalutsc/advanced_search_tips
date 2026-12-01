<?php

namespace Drupal\Tests\advanced_search_tips\Functional;

use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the tips modal and the request validation on real pages.
 *
 * @group advanced_search_tips
 */
#[RunTestsInSeparateProcesses]
class SearchTipsPageTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'block',
    'asset_injector',
    'block_content',
    'context',
    'fontawesome',
    'advanced_search_tips',
    'advanced_search_tips_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The settings belong to advanced_search, which CI doesn't install.
   *
   * @var string[]
   */
  protected static $configSchemaCheckerExclusions = [
    'advanced_search.settings',
  ];

  /**
   * Requests a path as the first request of a new browser session.
   *
   * The request validation only applies to requests without a Referer
   * header, which the test browser sends once it has a history.
   *
   * @param string $path
   *   The path.
   * @param array $query
   *   The query parameters.
   */
  protected function getWithoutReferer(string $path, array $query = []): void {
    $this->getSession()->reset();
    $this->drupalGet($path, ['query' => $query]);
  }

  /**
   * Forms on every other page still work without advanced_search installed.
   */
  public function testOtherFormsRender(): void {
    $this->drupalGet(Url::fromRoute('user.login'));
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldExists('name');
    $this->assertSession()->elementNotExists('css', '#advancedSearchTipsModelCenter');

    $this->drupalLogin($this->drupalCreateUser(['administer site configuration']));
    $this->drupalGet('admin/config/system/site-information');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldExists('site_name');
  }

  /**
   * The search page gets the tips button and modal, with no settings saved.
   */
  public function testModalWithEmptyConfig(): void {
    $this->drupalGet('advanced-search-tips-test/search');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementExists('css', '#search-help button[data-ast-modal-open="#advancedSearchTipsModelCenter"]');
    $this->assertSession()->elementExists('css', '#advancedSearchTipsModelCenter[data-ast-modal] .modal-body');
    $this->assertSession()->elementTextEquals('css', '#advancedSearchTipsModelCenter .modal-title', 'Advanced Search Tips');
    $this->assertSession()->responseContains('advanced_search_tips/js/advanced_search_tips.js');
    $this->assertSession()->responseContains('advanced_search_tips/css/bootstrap_modal.css');
    $this->assertSession()->checkboxNotChecked('recursive');
  }

  /**
   * The title is shown as text, the tips as the HTML the admin saved.
   */
  public function testModalContent(): void {
    $this->config('advanced_search.settings')
      ->set('tips_title', 'Tips & <img src=x onerror="alert(1)">')
      ->set('tips_html', '<table class="table table-bordered"><tr><td>AND</td><td><em>Narrows</em> your search</td></tr></table>')
      ->set('customize-include-sub-collections-label', 'Search sub-collections')
      ->set('enable-include-sub-collections', 1)
      ->save();
    $this->drupalGet('advanced-search-tips-test/search');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementTextEquals('css', '#advancedSearchTipsModelCenter .modal-title', 'Tips & <img src=x onerror="alert(1)">');
    $this->assertSession()->elementNotExists('css', '#advancedSearchTipsModelCenter .modal-title img');
    $this->assertSession()->elementExists('css', '#advancedSearchTipsModelCenter .modal-body table.table-bordered td em');
    $this->assertSession()->checkboxChecked('Search sub-collections');

    $this->config('advanced_search.settings')
      ->set('hide-include-sub-collections-checkbox', 1)
      ->save();
    $this->drupalGet('advanced-search-tips-test/search');
    $this->assertSession()->elementNotExists('css', 'input[name="recursive"][type="checkbox"]');
    $this->assertSession()->elementAttributeContains('css', 'input[name="recursive"][type="hidden"]', 'value', '1');
  }

  /**
   * Saved settings show on the next visit, also for anonymous visitors.
   */
  public function testSavedSettingsShownAtOnce(): void {
    $this->config('advanced_search.settings')
      ->set('tips_html', '<p>First tips</p>')
      ->save();
    $this->drupalGet('advanced-search-tips-test/search');
    $this->assertSession()->responseContains('<p>First tips</p>');

    // What the settings form saves (advanced_search's form saves the same
    // config object).
    $this->config('advanced_search.settings')
      ->set('tips_title', 'Searching the collections')
      ->set('tips_html', '<p>Second tips</p>')
      ->save();
    $this->drupalGet('advanced-search-tips-test/search');
    $this->assertSession()->elementTextEquals('css', '#advancedSearchTipsModelCenter .modal-title', 'Searching the collections');
    $this->assertSession()->responseContains('<p>Second tips</p>');
    $this->assertSession()->responseNotContains('<p>First tips</p>');
  }

  /**
   * Malformed direct requests to the search page get a 400 response.
   */
  public function testRequestValidation(): void {
    $bad = ['a' => [['f' => 'all']]];
    // Off (as saved by the settings form).
    $this->config('advanced_search.settings')
      ->set('search_request_validation', 0)
      ->save();
    $this->getWithoutReferer('advanced-search-tips-test/search', $bad);
    $this->assertSession()->statusCodeEquals(200);

    $this->config('advanced_search.settings')
      ->set('search_request_validation', 1)
      ->save();
    $this->getWithoutReferer('advanced-search-tips-test/search', $bad);
    $this->assertSession()->statusCodeEquals(400);
    $this->getWithoutReferer('advanced-search-tips-test/search', ['a' => ['maps']]);
    $this->assertSession()->statusCodeEquals(400);
    $this->getWithoutReferer('advanced-search-tips-test/search', [
      'a' => [['f' => 'all', 'i' => 'IS', 'v' => 'maps']],
      'f' => ['type:Image'],
    ]);
    $this->assertSession()->statusCodeEquals(200);
    $this->getWithoutReferer('advanced-search-tips-test/other', $bad);
    $this->assertSession()->statusCodeEquals(200);
  }

}
