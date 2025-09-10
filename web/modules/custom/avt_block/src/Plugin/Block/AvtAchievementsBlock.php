<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\node\Entity\Node;

/**
 * Provides an 'AVT Achievements' Block.
 *
 * @Block(
 *   id = "avt_achievements_block",
 *   admin_label = @Translation("AVT Achievements"),
 *   category = @Translation("AVT Blocks"),
 *   context_definitions = {
 *   }
 * )
 */
class AvtAchievementsBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'section_title' => 'Achievements',
      'section_icon_fid' => '',
      'know_more_text' => 'Know More',
      'know_more_url' => '#',
      'achievements_limit' => 6,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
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

  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    $config = $this->getConfiguration();

    // Section configuration
    $form['section_config'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Section Configuration'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['section_config']['section_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Section Title'),
      '#default_value' => $config['section_title'],
      '#required' => TRUE,
    ];

    $form['section_config']['section_icon'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Section Icon'),
      '#upload_location' => $this->getDateBasedUploadLocation(),
      '#upload_validators' => [],
      '#constraints' => [
        'FileExtension' => ['png', 'jpg', 'jpeg', 'svg'],
        'FileSizeLimit' => ['maxSize' => '5MB'],
      ],
      '#default_value' => !empty($config['section_icon_fid']) ? [$config['section_icon_fid']] : [],
      '#description' => $this->t('Upload an icon for the achievements section. Maximum file size: 5MB. Files will be automatically organized in year-month folders like Drupal media uploads.'),
    ];

    $form['section_config']['achievements_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of Achievements to Display'),
      '#default_value' => $config['achievements_limit'],
      '#min' => 1,
      '#max' => 12,
      '#required' => TRUE,
      '#description' => $this->t('Maximum number of achievements to display on the homepage.'),
    ];

    $form['section_config']['know_more_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Know More Button Text'),
      '#default_value' => $config['know_more_text'],
      '#required' => TRUE,
    ];

    $form['section_config']['know_more_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Know More Button URL'),
      '#default_value' => $config['know_more_url'],
      '#required' => TRUE,
      '#description' => $this->t('URL for the "Know More" button. Use internal paths like /achievements or external URLs.'),
    ];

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

    \Drupal::logger('avt_achievements_block')->info('Form submission values: @values', [
      '@values' => print_r($values, TRUE),
    ]);

    $this->configuration['section_title'] = $values['section_config']['section_title'];
    $this->configuration['achievements_limit'] = $values['section_config']['achievements_limit'];
    $this->configuration['know_more_text'] = $values['section_config']['know_more_text'];
    $this->configuration['know_more_url'] = $values['section_config']['know_more_url'];

    // Handle section icon file
    if (!empty($values['section_config']['section_icon'][0])) {
      $file = File::load($values['section_config']['section_icon'][0]);
      if ($file) {
        $file->setPermanent();
        $file->save();
        $this->configuration['section_icon_fid'] = $file->id();
      }
    } else {
      $this->configuration['section_icon_fid'] = '';
    }

    \Drupal::logger('avt_achievements_block')->info('Configuration saved: @config', [
      '@config' => print_r($this->configuration, TRUE),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
    // Get achievements from content type where field_set_home is TRUE
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'achievements')
      ->condition('status', 1)
      ->condition('field_set_home', 1)
      ->sort('created', 'DESC')
      ->range(0, $config['achievements_limit'] ?? 6)
      ->accessCheck(FALSE); // Disable access check for admin block
    
    $nids = $query->execute();
    $achievements = [];
    
    if (!empty($nids)) {
      $nodes = Node::loadMultiple($nids);
      
      foreach ($nodes as $node) {
        $achievement = [
          'title' => $node->getTitle(),
          'url' => $node->toUrl()->toString(),
          'thumbnail_image' => '',
          'date' => '',
        ];
        
        // Get thumbnail image
        if ($node->hasField('field_thumbnail') && !$node->get('field_thumbnail')->isEmpty()) {
          $thumbnail_entity = $node->get('field_thumbnail')->entity;
          if ($thumbnail_entity) {
            // Check if it's a Media entity or File entity
            if ($thumbnail_entity->getEntityTypeId() === 'media') {
              // It's a Media entity, get the source file
              $source_field = $thumbnail_entity->getSource()->getSourceFieldDefinition($thumbnail_entity->bundle->entity)->getName();
              if ($thumbnail_entity->hasField($source_field) && !$thumbnail_entity->get($source_field)->isEmpty()) {
                $file = $thumbnail_entity->get($source_field)->entity;
                if ($file) {
                  $achievement['thumbnail_image'] = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
                }
              }
            } else {
              // It's a File entity
              $achievement['thumbnail_image'] = \Drupal::service('file_url_generator')->generateString($thumbnail_entity->getFileUri());
            }
          }
        }
        
        // Get date
        if ($node->hasField('field_date') && !$node->get('field_date')->isEmpty()) {
          $date_value = $node->get('field_date')->value;
          if ($date_value) {
            $achievement['date'] = \Drupal::service('date.formatter')->format(strtotime($date_value), 'custom', 'M d, Y');
          }
        }
        
        $achievements[] = $achievement;
      }
    }
    
    // Get section icon URL
    $section_icon_url = '';
    if (!empty($config['section_icon_fid'])) {
      $icon_file = File::load($config['section_icon_fid']);
      if ($icon_file) {
        $section_icon_url = \Drupal::service('file_url_generator')->generateString($icon_file->getFileUri());
      }
    }
    
    return [
      '#theme' => 'avt_achievements',
      '#section_title' => $config['section_title'] ?? 'Achievements',
      '#section_icon_url' => $section_icon_url,
      '#achievements' => $achievements,
      '#know_more_text' => $config['know_more_text'] ?? 'Know More',
      '#know_more_url' => $config['know_more_url'] ?? '#',
      '#cache' => [
        'max-age' => 3600, // Cache for 1 hour
        'tags' => ['node_list:achievements'],
      ],
    ];
  }
}
