<?php

namespace Drupal\advanced_search_tips_test\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Stand-in for the advanced_search module's AdvancedSearchForm.
 *
 * It has the same form ID and the "Include Sub-Collections" checkbox at the
 * same place, which is all advanced_search_tips_form_alter() relies on.
 */
class AdvancedSearchForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'advanced_search_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['ajax'] = [
      '#type' => 'container',
    ];
    $form['ajax']['recursive'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Include Sub-Collections'),
      '#default_value' => FALSE,
    ];
    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Search'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
  }

}
