<?php

namespace Drupal\avt_slider\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides a 'AVT Slider' Block.
 *
 * @Block(
 *   id = "avt_slider_block",
 *   admin_label = @Translation("AVT Hero Slider"),
 *   category = @Translation("Custom"),
 * )
 */
class AvtSliderBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'slides' => [],
    ] + parent::defaultConfiguration();
  }

  /**
   * Gets the date-based upload location like Drupal media.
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
      \Drupal::logger('avt_slider')->error('Could not create upload directory: @dir', ['@dir' => $upload_location]);
      $upload_location = 'public://';
    }
    
    return $upload_location;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);

    // Always use $this->configuration['slides'] for editing
    $slides = $this->configuration['slides'] ?? [];
    $total_slides = count($slides) > 0 ? count($slides) + 1 : 1;

    for ($i = 0; $i < $total_slides; $i++) {
      $slide = $slides[$i] ?? [];
      $is_existing = isset($slides[$i]) && !empty($slide);
      $form["slide_$i"] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Slide @num', ['@num' => $i + 1]),
        '#collapsible' => TRUE,
        '#collapsed' => !$is_existing,
      ];
      $form["slide_$i"]["image_$i"] = [
        '#type' => 'managed_file',
        '#title' => $this->t('Image'),
        '#upload_location' => $this->getDateBasedUploadLocation(),
        '#upload_validators' => [],
        '#constraints' => [
          'FileExtension' => ['png', 'jpg', 'jpeg', 'gif'],
          'FileSizeLimit' => ['maxSize' => '20MB'],
        ],
        '#default_value' => !empty($slide['image_fid']) ? [$slide['image_fid']] : [],
        '#description' => $this->t('Upload slider image (PNG, JPG, JPEG, GIF). Maximum file size: 20MB. Files will be automatically organized in year-month folders like Drupal media uploads.'),
      ];
      $form["slide_$i"]["subtitle_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Subtitle'),
        '#default_value' => $slide['subtitle'] ?? '',
      ];
      $form["slide_$i"]["title_$i"] = [
        '#type' => 'textarea',
        '#title' => $this->t('Title'),
        '#default_value' => $slide['title'] ?? '',
        '#rows' => 2,
      ];
      $form["slide_$i"]["description_$i"] = [
        '#type' => 'textarea',
        '#title' => $this->t('Description'),
        '#default_value' => $slide['description'] ?? '',
        '#rows' => 3,
      ];
      if ($is_existing) {
        $form["slide_$i"]["delete_$i"] = [
          '#type' => 'checkbox',
          '#title' => $this->t('Delete this slide'),
        ];
      }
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

    $slides = [];
    $file_usage = \Drupal::service('file.usage');
    $block_id = $this->getPluginId();

    // Dynamically process slides based on submitted form keys
    foreach ($values as $key => $fieldset) {
      if (strpos($key, 'slide_') === 0 && is_array($fieldset)) {
        $i = str_replace('slide_', '', $key);
        if (isset($fieldset["delete_$i"]) && $fieldset["delete_$i"]) {
          continue; // Skip deleted slides
        }
        $image_fid = '';
        if (!empty($fieldset["image_$i"][0])) {
          $file = File::load($fieldset["image_$i"][0]);
          if ($file) {
            $file->setPermanent();
            $file->save();
            $file_usage->add($file, 'avt_slider', 'block', $block_id);
            $image_fid = $file->id();
          }
        }
        $subtitle = $fieldset["subtitle_$i"] ?? '';
        $title = $fieldset["title_$i"] ?? '';
        $description = $fieldset["description_$i"] ?? '';
        if (!empty($image_fid) || !empty($subtitle) || !empty($title) || !empty($description)) {
          $slides[] = [
            'image_fid' => $image_fid,
            'subtitle' => $subtitle,
            'title' => $title,
            'description' => $description,
          ];
        }
      }
    }
    $this->configuration['slides'] = $slides;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    $slides = [];
    
    // Build slides from configuration
    foreach ($config['slides'] ?? [] as $slide_config) {
      $image_url = '';
      if (!empty($slide_config['image_fid'])) {
        $file = File::load($slide_config['image_fid']);
        if ($file) {
          $image_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        }
      }
      
      // Only include slides that have either an image or content
      if (!empty($image_url) || !empty($slide_config['title']) || !empty($slide_config['subtitle'])) {
        $slides[] = [
          'image' => $image_url,
          'subtitle' => $slide_config['subtitle'] ?? '',
          'title' => $slide_config['title'] ?? '',
          'description' => $slide_config['description'] ?? '',
        ];
      }
    }
    
    return [
      '#theme' => 'avt_slider',
      '#slides' => $slides,
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
