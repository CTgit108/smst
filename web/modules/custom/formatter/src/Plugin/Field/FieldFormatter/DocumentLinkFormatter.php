<?php

namespace Drupal\formatter\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;

/**
 * Plugin implementation of the 'document_link_formatter' formatter.
 *
 * @FieldFormatter(
 *   id = "document_link_formatter",
 *   label = @Translation("Document Link (Media File, Any Field)"),
 *   field_types = {
 *     "entity_reference"
 *   },
 *   target_type = "media"
 * )
 */
class DocumentLinkFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'link_text' => '',
      'css_class' => '',
      'target' => '_blank',
      'show_full_path' => FALSE,
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $elements['link_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Link text'),
      '#description' => $this->t('Leave empty to use the file name. Available tokens: [filename] for file name, [fileicon] for file type icon with name (e.g., "📄 PDF").'),
      '#default_value' => $this->getSetting('link_text'),
    ];
    $elements['css_class'] = [
      '#type' => 'textfield',
      '#title' => $this->t('CSS class'),
      '#description' => $this->t('Add a CSS class to the link.'),
      '#default_value' => $this->getSetting('css_class'),
    ];
    $elements['target'] = [
      '#type' => 'select',
      '#title' => $this->t('Link target'),
      '#options' => [
        '_blank' => $this->t('New tab (_blank)'),
        '_self' => $this->t('Same tab (_self)'),
        '_parent' => $this->t('Parent frame (_parent)'),
        '_top' => $this->t('Top frame (_top)'),
      ],
      '#default_value' => $this->getSetting('target'),
    ];
    $elements['show_full_path'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show full file path as link text'),
      '#default_value' => $this->getSetting('show_full_path'),
    ];
    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];
    $summary[] = $this->t('Link text: @text', ['@text' => $this->getSetting('link_text') ?: $this->t('File name')]);
    $summary[] = $this->t('CSS class: @class', ['@class' => $this->getSetting('css_class') ?: $this->t('None')]);
    $summary[] = $this->t('Target: @target', ['@target' => $this->getSetting('target')]);
    $summary[] = $this->getSetting('show_full_path') ? $this->t('Show full file path') : $this->t('Show file name');
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $link_text_setting = $this->getSetting('link_text');
    $css_class = $this->getSetting('css_class');
    $target = $this->getSetting('target');
    $show_full_path = $this->getSetting('show_full_path');

    foreach ($items as $delta => $item) {
      if ($item->entity instanceof MediaInterface) {
        $media = $item->entity;
        foreach ($media->getFieldDefinitions() as $field_name => $definition) {
          if ($definition->getType() === 'file' && !$media->get($field_name)->isEmpty()) {
            $file = $media->get($field_name)->entity;
            if ($file instanceof FileInterface) {
              $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
              $filename = $file->getFilename();

              if ($show_full_path) {
                // Output only the URL as plain text.
                $elements[$delta] = [
                  '#markup' => $url,
                ];
              }
              else {
                // Get file extension for icon determination
                $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                // Determine file type icon and text
                $file_icon_html = $this->getFileIconHtml($file_extension);
                
                // Check if [fileicon] token is used to add file type classes
                $uses_file_icon = !empty($link_text_setting) && strpos($link_text_setting, '[fileicon]') !== false;
                
                // Output as a link with all settings.
                if (!empty($link_text_setting)) {
                  $link_text = $link_text_setting;
                  $link_text = str_replace('[filename]', $filename, $link_text);
                  $link_text = str_replace('[fileicon]', $file_icon_html, $link_text);
                } else {
                  $link_text = $filename;
                }
                
                $attributes = [];
                $css_classes = [];
                
                // Add user-defined CSS classes
                if (!empty($css_class)) {
                  $css_classes[] = $css_class;
                }
                
                // Add file type specific classes when [fileicon] is used
                if ($uses_file_icon) {
                  $css_classes[] = 'file-link';
                  $css_classes[] = 'file-type-' . $file_extension;
                  
                  // Add Bootstrap contextual classes for common file types
                  $bootstrap_classes = $this->getBootstrapFileTypeClass($file_extension);
                  if ($bootstrap_classes) {
                    $css_classes = array_merge($css_classes, $bootstrap_classes);
                  }
                }
                
                if (!empty($css_classes)) {
                  $attributes['class'] = $css_classes;
                }
                
                if (!empty($target)) {
                  $attributes['target'] = $target;
                }
                $elements[$delta] = [
                  '#type' => 'link',
                  '#title' => ['#markup' => $link_text],
                  '#url' => \Drupal\Core\Url::fromUri($url),
                  '#attributes' => $attributes,
                ];
              }
              break;
            }
          }
        }
      }
    }

    return $elements;
  }

  /**
   * Get file icon HTML based on file extension.
   *
   * @param string $file_extension
   *   The file extension.
   *
   * @return string
   *   HTML string with icon and file type text.
   */
  private function getFileIconHtml($file_extension) {
    $file_type_mappings = [
      'pdf' => ['icon' => 'bi bi-file-earmark-pdf', 'text' => 'PDF'],
      'doc' => ['icon' => 'bi bi-file-earmark-word', 'text' => 'DOC'],
      'docx' => ['icon' => 'bi bi-file-earmark-word', 'text' => 'DOC'],
      'xls' => ['icon' => 'bi bi-file-earmark-excel', 'text' => 'XLS'],
      'xlsx' => ['icon' => 'bi bi-file-earmark-excel', 'text' => 'XLS'],
      'ppt' => ['icon' => 'bi bi-file-earmark-slides', 'text' => 'PPT'],
      'pptx' => ['icon' => 'bi bi-file-earmark-slides', 'text' => 'PPT'],
      'jpg' => ['icon' => 'bi bi-file-earmark-image', 'text' => 'IMAGE'],
      'jpeg' => ['icon' => 'bi bi-file-earmark-image', 'text' => 'IMAGE'],
      'png' => ['icon' => 'bi bi-file-earmark-image', 'text' => 'IMAGE'],
      'gif' => ['icon' => 'bi bi-file-earmark-image', 'text' => 'IMAGE'],
      'zip' => ['icon' => 'bi bi-file-earmark-zip', 'text' => 'ARCHIVE'],
      'rar' => ['icon' => 'bi bi-file-earmark-zip', 'text' => 'ARCHIVE'],
      '7z' => ['icon' => 'bi bi-file-earmark-zip', 'text' => 'ARCHIVE'],
      'txt' => ['icon' => 'bi bi-file-earmark-text', 'text' => 'TEXT'],
      'mp4' => ['icon' => 'bi bi-file-earmark-play', 'text' => 'VIDEO'],
      'avi' => ['icon' => 'bi bi-file-earmark-play', 'text' => 'VIDEO'],
      'mov' => ['icon' => 'bi bi-file-earmark-play', 'text' => 'VIDEO'],
      'mp3' => ['icon' => 'bi bi-file-earmark-music', 'text' => 'AUDIO'],
      'wav' => ['icon' => 'bi bi-file-earmark-music', 'text' => 'AUDIO'],
    ];

    if (isset($file_type_mappings[$file_extension])) {
      $mapping = $file_type_mappings[$file_extension];
      return '<i class="' . $mapping['icon'] . '"></i> ' . $mapping['text'];
    }

    // Default fallback
    $file_type = strtoupper($file_extension);
    return '<i class="bi bi-file-earmark"></i> ' . $file_type;
  }

  /**
   * Get Bootstrap contextual classes for file types.
   *
   * @param string $file_extension
   *   The file extension.
   *
   * @return array
   *   Array of Bootstrap CSS classes.
   */
  private function getBootstrapFileTypeClass($file_extension) {
    $bootstrap_mappings = [
      // Document types - use text-primary (blue)
      'pdf' => ['text-danger', 'border-danger'], // Red for PDF
      'doc' => ['text-primary', 'border-primary'], // Blue for Word docs
      'docx' => ['text-primary', 'border-primary'],
      
      // Spreadsheets - use text-success (green)
      'xls' => ['text-success', 'border-success'],
      'xlsx' => ['text-success', 'border-success'],
      
      // Presentations - use text-warning (orange/yellow)
      'ppt' => ['text-warning', 'border-warning'],
      'pptx' => ['text-warning', 'border-warning'],
      
      // Images - use text-info (light blue)
      'jpg' => ['text-info', 'border-info'],
      'jpeg' => ['text-info', 'border-info'],
      'png' => ['text-info', 'border-info'],
      'gif' => ['text-info', 'border-info'],
      
      // Archives - use text-secondary (gray)
      'zip' => ['text-secondary', 'border-secondary'],
      'rar' => ['text-secondary', 'border-secondary'],
      '7z' => ['text-secondary', 'border-secondary'],
      
      // Media files - use text-dark
      'mp4' => ['text-dark', 'border-dark'],
      'avi' => ['text-dark', 'border-dark'],
      'mov' => ['text-dark', 'border-dark'],
      'mp3' => ['text-dark', 'border-dark'],
      'wav' => ['text-dark', 'border-dark'],
      
      // Text files - use text-muted
      'txt' => ['text-muted', 'border-muted'],
    ];

    return isset($bootstrap_mappings[$file_extension]) ? $bootstrap_mappings[$file_extension] : ['text-primary'];
  }
}