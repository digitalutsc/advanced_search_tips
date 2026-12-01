<?php

namespace Drupal\Tests\advanced_search_tips\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\advanced_search_tips\Stub\SettingsFormConstants;
use Drupal\advanced_search_tips_test\Form\AdvancedSearchForm;
use Drupal\language\Entity\ConfigurableLanguage;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests advanced_search_tips_form_alter() and its submit handler.
 *
 * @group advanced_search_tips
 */
#[RunTestsInSeparateProcesses]
class FormAlterTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'filter',
    'advanced_search_tips',
    'advanced_search_tips_test',
  ];

  /**
   * The settings belong to advanced_search, which CI doesn't install.
   *
   * Advanced_search_tips keeps its own settings in advanced_search.settings,
   * whose schema (when advanced_search is installed) doesn't list them.
   *
   * @var string[]
   */
  protected static $configSchemaCheckerExclusions = [
    'advanced_search.settings',
  ];

  /**
   * Saves values in advanced_search.settings.
   *
   * @param array $values
   *   Config key => value.
   */
  protected function setSettings(array $values): void {
    $config = $this->config('advanced_search.settings');
    foreach ($values as $key => $value) {
      $config->set($key, $value);
    }
    $config->save();
  }

  /**
   * Builds the stand-in advanced search form and renders it.
   *
   * @return array
   *   The built form (after advanced_search_tips_form_alter()).
   */
  protected function buildSearchForm(): array {
    $form = $this->container->get('form_builder')
      ->getForm(AdvancedSearchForm::class);
    $build = $form;
    $this->render($build);
    return $form;
  }

  /**
   * Other forms are left alone, without advanced_search installed.
   */
  public function testOtherFormsUntouched(): void {
    $form = ['name' => ['#type' => 'textfield']];
    $original = $form;
    $form_state = new FormState();
    advanced_search_tips_form_alter($form, $form_state, 'user_login_form');
    $this->assertSame($original, $form);
  }

  /**
   * With no settings saved, the search form gets the default tips modal.
   */
  public function testSearchFormEmptyConfig(): void {
    $form = $this->buildSearchForm();

    $this->assertContains('advanced_search_tips/advanced.search.tips', $form['#attached']['library']);
    $this->assertContains('advanced_search_tips/bootstrap.modal', $form['#attached']['library']);
    $this->assertRaw('data-ast-modal-open="#advancedSearchTipsModelCenter"');
    $this->assertRaw('id="advancedSearchTipsModelCenter"');
    $this->assertRaw('data-ast-modal-close');
    $this->assertModalTitle('Advanced Search Tips', '.modal-title');

    // The checkbox is unchanged.
    $this->assertSame('checkbox', $form['ajax']['recursive']['#type']);
    $this->assertFalse($form['ajax']['recursive']['#default_value']);
    $this->assertSame('Include Sub-Collections', (string) $form['ajax']['recursive']['#title']);
  }

  /**
   * The title is plain text; the tips are the HTML the admin entered.
   */
  public function testTitleEscapedTipsHtmlKept(): void {
    $this->setSettings([
      'tips_title' => 'Tips & <em>tricks</em><script>alert("t")</script>',
      'tips_html' => '<table class="table"><tr><td>AND</td><td><strong>Narrows</strong></td></tr></table>',
    ]);
    $this->buildSearchForm();

    $this->assertRaw('Tips &amp; &lt;em&gt;tricks&lt;/em&gt;&lt;script&gt;alert(&quot;t&quot;)&lt;/script&gt;');
    $this->assertNoRaw('<em>tricks</em>');
    $this->assertNoRaw('<script>alert("t")</script>');
    $this->assertRaw('<table class="table"><tr><td>AND</td><td><strong>Narrows</strong></td></tr></table>');
  }

  /**
   * Asserts the text of the modal title.
   *
   * @param string $expected
   *   The expected title.
   * @param string $selector
   *   The CSS class of the element.
   */
  protected function assertModalTitle(string $expected, string $selector): void {
    $elements = $this->cssSelect($selector);
    $this->assertCount(1, $elements);
    $this->assertSame($expected, trim((string) $elements[0]));
  }

  /**
   * The sub-collections settings change the checkbox.
   */
  public function testIncludeSubCollectionsSettings(): void {
    $this->setSettings([
      'enable-include-sub-collections' => 1,
      'customize-include-sub-collections-label' => 'Search sub-collections too',
    ]);
    $form = $this->buildSearchForm();
    $this->assertSame('checkbox', $form['ajax']['recursive']['#type']);
    $this->assertTrue($form['ajax']['recursive']['#default_value']);
    $this->assertSame('Search sub-collections too', $form['ajax']['recursive']['#title']);

    $this->setSettings(['hide-include-sub-collections-checkbox' => 1]);
    $form = $this->buildSearchForm();
    $this->assertSame('hidden', $form['ajax']['recursive']['#type']);
    $this->assertSame('1', $form['ajax']['recursive']['#value']);

    $this->setSettings(['enable-include-sub-collections' => 0]);
    $form = $this->buildSearchForm();
    $this->assertSame('hidden', $form['ajax']['recursive']['#type']);
    $this->assertSame('0', $form['ajax']['recursive']['#value']);
    $this->assertFalse($form['ajax']['recursive']['#default_value']);
  }

  /**
   * A search form without the checkbox gets the modal only.
   */
  public function testSearchFormWithoutCheckbox(): void {
    $this->setSettings([
      'enable-include-sub-collections' => 1,
      'hide-include-sub-collections-checkbox' => 1,
    ]);
    $form = ['actions' => ['#type' => 'actions']];
    $form_state = new FormState();
    advanced_search_tips_form_alter($form, $form_state, 'advanced_search_form');
    $this->assertArrayNotHasKey('ajax', $form);
    $this->assertArrayHasKey('advanced_search_tips_modal-popup', $form);
    $this->assertArrayHasKey('advanced_search_tips_button', $form);
  }

  /**
   * On a multilingual site only the current language's tips are shown.
   */
  public function testMultilingualTips(): void {
    $this->enableModules(['language']);
    $this->installConfig(['language']);
    ConfigurableLanguage::createFromLangcode('fr')->save();
    $this->assertTrue($this->container->get('language_manager')->isMultilingual());

    $this->setSettings([
      'tips_html' => '<div lang="en"><p>Use AND to narrow</p></div><div lang="fr"><p>Utilisez ET pour préciser</p></div><p>Untagged</p>',
    ]);
    $this->buildSearchForm();
    $this->assertRaw('<p>Use AND to narrow</p>');
    $this->assertNoRaw('Utilisez');
    $this->assertNoRaw('Untagged');

    $this->config('system.site')->set('default_langcode', 'fr')->save();
    $this->container->get('language_manager')->reset();
    $this->container->get('language.default')->set(ConfigurableLanguage::load('fr'));
    $this->container->get('language_manager')->reset();
    $this->buildSearchForm();
    $this->assertRaw('<p>Utilisez ET pour préciser</p>');
    $this->assertNoRaw('Use AND');

    // No tips saved yet: an empty modal body, no error.
    $this->setSettings(['tips_html' => NULL]);
    $this->buildSearchForm();
    $this->assertRaw('id="advancedSearchTipsModelCenter"');
  }

  /**
   * The settings form gets the tips fields, defaulting to the shipped tips.
   */
  public function testSettingsFormFields(): void {
    $form = [];
    $form_state = new FormState();
    advanced_search_tips_form_alter($form, $form_state, 'advanced_search_settings_form');

    $default = file_get_contents(dirname(__DIR__, 3) . '/assets/default_tip_htmls.txt');
    $tips = $form['advanced_search_tips'];
    $this->assertSame('Advanced Search Tips', $tips['tips_title']['#default_value']);
    $this->assertSame('text_format', $tips['tips_html']['#type']);
    $this->assertSame($default, $tips['tips_html']['#default_value']);
    $this->assertSame(['full_html'], $tips['tips_html']['#allowed_formats']);
    $validation = $form['advanced_search_validation'];
    $this->assertFalse($validation['search_request_validation']['#default_value']);
    $this->assertFalse($validation['enable-include-sub-collections']['#default_value']);
    $this->assertFalse($validation['hide-include-sub-collections-checkbox']['#default_value']);
    $this->assertSame('Include Sub-Collections', $validation['customize-include-sub-collections-label']['#default_value']);
    $this->assertContains('advanced_search_tips_form_submit', $form['#submit']);

    // Saved values are the defaults next time.
    $this->setSettings([
      'tips_title' => 'Search help',
      'tips_html' => '<p>Help</p>',
      'search_request_validation' => 1,
      'enable-include-sub-collections' => 1,
      'hide-include-sub-collections-checkbox' => 0,
      'customize-include-sub-collections-label' => 'Sub-collections',
    ]);
    $form = [];
    advanced_search_tips_form_alter($form, $form_state, 'advanced_search_settings_form');
    $this->assertSame('Search help', $form['advanced_search_tips']['tips_title']['#default_value']);
    $this->assertSame('<p>Help</p>', $form['advanced_search_tips']['tips_html']['#default_value']);
    $this->assertSame(1, $form['advanced_search_validation']['search_request_validation']['#default_value']);
    $this->assertSame(1, $form['advanced_search_validation']['enable-include-sub-collections']['#default_value']);
    $this->assertSame(0, $form['advanced_search_validation']['hide-include-sub-collections-checkbox']['#default_value']);
    $this->assertSame('Sub-collections', $form['advanced_search_validation']['customize-include-sub-collections-label']['#default_value']);
  }

  /**
   * The submit handler saves the tips settings next to advanced_search's.
   */
  public function testSettingsFormSubmit(): void {
    if (!class_exists('Drupal\advanced_search\Form\SettingsForm')) {
      class_alias(SettingsFormConstants::class, 'Drupal\advanced_search\Form\SettingsForm');
    }
    $this->setSettings(['query_fields' => ['title'], 'no_follow' => 1]);

    $form = [];
    $form_state = new FormState();
    $form_state->setValues([
      'form_id' => 'advanced_search_settings_form',
      'search_query_parameter' => 'a',
      'search_recursive_parameter' => 'r',
      'search_add_operator' => 'IS',
      'search_remove_operator' => 'NOT',
      'facet_truncate' => '32',
      'lucene_on_off' => 1,
      'lucene_label' => 'Lucene',
      'all_fields_on_off' => 0,
      'list_on_off' => 1,
      'grid_on_off' => 1,
      'default-display-mode' => 'grid',
      'tips_html' => ['value' => '<p>Tips</p>', 'format' => 'full_html'],
      'tips_title' => 'Search tips',
      'search_request_validation' => 1,
      'enable-include-sub-collections' => 0,
      'hide-include-sub-collections-checkbox' => 1,
      'customize-include-sub-collections-label' => 'Sub-collections',
    ]);
    advanced_search_tips_form_submit($form, $form_state);

    $config = $this->config('advanced_search.settings');
    $this->assertSame('<p>Tips</p>', $config->get('tips_html'));
    $this->assertSame('Search tips', $config->get('tips_title'));
    $this->assertSame(1, $config->get('search_request_validation'));
    $this->assertSame(0, $config->get('enable-include-sub-collections'));
    $this->assertSame(1, $config->get('hide-include-sub-collections-checkbox'));
    $this->assertSame('Sub-collections', $config->get('customize-include-sub-collections-label'));
    $this->assertSame('a', $config->get('search_query_parameter'));
    $this->assertSame('grid', $config->get('default-display-mode'));
    // Keys the handler doesn't manage are kept.
    $this->assertSame(['title'], $config->get('query_fields'));
    $this->assertSame(1, $config->get('no_follow'));

    // Another form's submission saves nothing.
    $form_state->setValue('form_id', 'other_form');
    $form_state->setValue('tips_title', 'Changed');
    advanced_search_tips_form_submit($form, $form_state);
    $this->assertSame('Search tips', $this->config('advanced_search.settings')->get('tips_title'));
  }

}
