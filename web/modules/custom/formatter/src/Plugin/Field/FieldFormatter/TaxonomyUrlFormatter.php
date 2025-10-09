<?php

namespace Drupal\formatter\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\taxonomy\Entity\Term;

/**
 * Plugin implementation of the 'taxonomy_url_text' formatter.
 *
 * @FieldFormatter(
 *   id = "taxonomy_url_text",
 *   label = @Translation("Taxonomy URL as Text"),
 *   field_types = {
 *     "entity_reference"
 *   }
 * )
 */
class TaxonomyUrlFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'url_format' => 'absolute',
      'show_base_url' => FALSE,
      'custom_prefix' => '',
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $elements['url_format'] = [
      '#type' => 'select',
      '#title' => $this->t('URL format'),
      '#default_value' => $this->getSetting('url_format'),
      '#options' => [
        'absolute' => $this->t('Absolute URL (with domain)'),
        'relative' => $this->t('Relative URL (path only)'),
        'path_only' => $this->t('Path only (without /taxonomy/term/)'),
      ],
      '#description' => $this->t('Choose how the URL should be formatted.'),
    ];

    $elements['show_base_url'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show base URL only'),
      '#default_value' => $this->getSetting('show_base_url'),
      '#description' => $this->t('If checked, will show only the base URL without the specific term path.'),
    ];

    $elements['custom_prefix'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom prefix'),
      '#default_value' => $this->getSetting('custom_prefix'),
      '#description' => $this->t('Optional text to prepend to the URL.'),
    ];

    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];
    $format = $this->getSetting('url_format');
    $show_base = $this->getSetting('show_base_url');
    $prefix = $this->getSetting('custom_prefix');

    $format_labels = [
      'absolute' => $this->t('Absolute URL'),
      'relative' => $this->t('Relative URL'),
      'path_only' => $this->t('Path only'),
    ];

    $summary[] = $this->t('Format: @format', ['@format' => $format_labels[$format]]);
    
    if ($show_base) {
      $summary[] = $this->t('Base URL only');
    }
    
    if (!empty($prefix)) {
      $summary[] = $this->t('Prefix: @prefix', ['@prefix' => $prefix]);
    }

    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $url_format = $this->getSetting('url_format');
    $show_base_url = $this->getSetting('show_base_url');
    $custom_prefix = $this->getSetting('custom_prefix');

    foreach ($items as $delta => $item) {
      $target_id = $item->target_id;
      
      if (!$target_id) {
        continue;
      }

      // Load the taxonomy term
      $term = Term::load($target_id);
      if (!$term) {
        continue;
      }

      $url_text = '';

      if ($show_base_url) {
        // Show only base URL
        $base_url = \Drupal::request()->getSchemeAndHttpHost();
        $url_text = $base_url;
      } else {
        // Generate the taxonomy term URL
        $url = $term->toUrl();
        
        switch ($url_format) {
          case 'absolute':
            $url_text = $url->setAbsolute()->toString();
            break;
            
          case 'relative':
            $url_text = $url->toString();
            break;
            
          case 'path_only':
            // Extract just the path part (e.g., "123" from "/taxonomy/term/123")
            $url_string = $url->toString();
            $path_parts = explode('/', trim($url_string, '/'));
            $url_text = end($path_parts);
            break;
        }
      }

      // Add custom prefix if provided
      if (!empty($custom_prefix)) {
        $url_text = $custom_prefix . $url_text;
      }

      $elements[$delta] = [
        '#plain_text' => $url_text,
        '#cache' => [
          'tags' => $term->getCacheTags(),
        ],
      ];
    }

    return $elements;
  }
}