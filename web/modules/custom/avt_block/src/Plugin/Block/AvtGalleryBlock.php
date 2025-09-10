<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides an 'AVT Gallery' Block.
 *
 * @Block(
 *   id = "avt_gallery_block",
 *   admin_label = @Translation("AVT Life@SMST Gallery"),
 *   category = @Translation("AVT Blocks"),
 * )
 */
class AvtGalleryBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'title' => 'Life@',
      'title_highlight' => 'SMST',
      'gallery_images' => [],
      'gallery_urls' => [],
    ] + parent::defaultConfiguration();
  }

  /**
   * Gets the date-based upload location.
   *
   * @return string
   *   The upload location path.
   */
  private function getDateBasedUploadLocation() {
    // Use the same pattern as Drupal media: public://YYYY-MM/
    $date = date('Y-m');
    $upload_location = 'public://' . $date . '/';
    
    // Ensure the directory exists and is writable
    $file_system = \Drupal::service('file_system');
    $directory_exists = $file_system->prepareDirectory(
      $upload_location, 
      \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS
    );
    
    if (!$directory_exists) {
      // Log error and fallback to public root
      \Drupal::logger('avt_block')->error('Could not create upload directory: @dir', ['@dir' => $upload_location]);
      $upload_location = 'public://';
    }
    
    return $upload_location;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    $config = $this->getConfiguration();

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title (first part)'),
      '#default_value' => $config['title'] ?? '',
      '#description' => $this->t('The first part of the title (e.g., "Life@")'),
    ];

    $form['title_highlight'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title Highlight'),
      '#default_value' => $config['title_highlight'] ?? '',
      '#description' => $this->t('The highlighted part of the title (e.g., "SMST")'),
    ];

    // Gallery images section
    $form['gallery_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Gallery Images'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
      '#description' => $this->t('Upload 9 images for the gallery grid. The images will be positioned automatically according to the grid layout.'),
    ];

    $gallery_images = $config['gallery_images'] ?? [];
    $gallery_urls = $config['gallery_urls'] ?? [];
    
    for ($i = 0; $i < 9; $i++) {
      $form['gallery_section']["gallery_item_$i"] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Gallery Item @num (item@num)', ['@num' => $i + 1]),
        '#collapsible' => TRUE,
        '#collapsed' => !isset($gallery_images[$i]) || empty($gallery_images[$i]),
      ];
      
      $form['gallery_section']["gallery_item_$i"]["gallery_image_$i"] = [
        '#type' => 'managed_file',
        '#title' => $this->t('Image'),
        '#upload_location' => $this->getDateBasedUploadLocation(),
        '#upload_validators' => [],
        '#constraints' => [
          'FileExtension' => ['png', 'jpg', 'jpeg', 'gif'],
          'FileSizeLimit' => ['maxSize' => '5MB'],
        ],
        '#default_value' => !empty($gallery_images[$i]) ? [$gallery_images[$i]] : [],
        '#description' => $this->t('Upload gallery image (PNG, JPG, JPEG, GIF). Maximum file size: 5MB.'),
      ];
      
      $form['gallery_section']["gallery_item_$i"]["gallery_url_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Link URL'),
        '#default_value' => $gallery_urls[$i] ?? '',
        '#description' => $this->t('Optional: Enter a URL to link this image to a gallery detail page.'),
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    parent::blockValidate($form, $form_state);
    
    // Ensure upload directory is accessible before file upload
    $upload_location = $this->getDateBasedUploadLocation();
    $file_system = \Drupal::service('file_system');
    
    if (!$file_system->prepareDirectory($upload_location, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS)) {
      $form_state->setError($form, $this->t('Upload directory could not be created or is not accessible: @dir', ['@dir' => $upload_location]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $values = $form_state->getValues();
    
    \Drupal::logger('avt_gallery_block')->info('Form submission values: @values', [
      '@values' => print_r($values, TRUE),
    ]);
    
    $file_usage = \Drupal::service('file.usage');
    $block_id = $this->getPluginId();

    // Handle gallery images and URLs
    $gallery_images = [];
    $gallery_urls = [];
    
    for ($i = 0; $i < 9; $i++) {
      // Access values from the nested fieldset structure
      if (!empty($values['gallery_section']["gallery_item_$i"]["gallery_image_$i"][0])) {
        $file = File::load($values['gallery_section']["gallery_item_$i"]["gallery_image_$i"][0]);
        if ($file) {
          $file->setPermanent();
          $file->save();
          $file_usage->add($file, 'avt_block', 'block', $block_id);
          $gallery_images[] = $file->id();
        }
      } else {
        $gallery_images[] = '';
      }
      
      // Store the URL for each gallery item from nested structure
      $gallery_urls[] = $values['gallery_section']["gallery_item_$i"]["gallery_url_$i"] ?? '';
    }

    $this->configuration['title'] = $values['title'];
    $this->configuration['title_highlight'] = $values['title_highlight'];
    $this->configuration['gallery_images'] = $gallery_images;
    $this->configuration['gallery_urls'] = $gallery_urls;
    
    \Drupal::logger('avt_gallery_block')->info('Configuration saved: @config', [
      '@config' => print_r($this->configuration, TRUE),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
    // Get gallery images URLs and combine with link URLs
    $gallery_items = [];
    $gallery_images = $config['gallery_images'] ?? [];
    $gallery_urls = $config['gallery_urls'] ?? [];
    
    for ($i = 0; $i < 9; $i++) {
      $image_url = '';
      if (!empty($gallery_images[$i])) {
        $file = File::load($gallery_images[$i]);
        if ($file) {
          $image_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        }
      }
      
      $gallery_items[] = [
        'image' => $image_url,
        'url' => $gallery_urls[$i] ?? '',
      ];
    }

    return [
      '#theme' => 'avt_gallery',
      '#title' => $config['title'] ?? '',
      '#title_highlight' => $config['title_highlight'] ?? '',
      '#gallery_items' => $gallery_items,
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
