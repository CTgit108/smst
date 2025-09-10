<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\node\Entity\Node;

/**
 * Provides an 'AVT Latest News' Block.
 *
 * @Block(
 *   id = "avt_latest_news_block",
 *   admin_label = @Translation("AVT Latest News"),
 *   category = @Translation("AVT Blocks"),
 *   context_definitions = {
 *   }
 * )
 */
class AvtLatestNewsBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'section_title' => 'Latest News',
      'section_icon_fid' => '',
      'know_more_text' => 'Know More',
      'know_more_url' => '#',
      'news_limit' => 4,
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
      '#description' => $this->t('Upload an icon for the news section. Files will be automatically organized in year-month folders like Drupal media uploads.'),
    ];

    $form['section_config']['news_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of News to Display'),
      '#default_value' => $config['news_limit'],
      '#min' => 1,
      '#max' => 12,
      '#required' => TRUE,
      '#description' => $this->t('Maximum number of news items to display.'),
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
      '#description' => $this->t('URL for the "Know More" button. Use internal paths like /news or external URLs.'),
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

    \Drupal::logger('avt_latest_news_block')->info('Form submission values: @values', [
      '@values' => print_r($values, TRUE),
    ]);

    $this->configuration['section_title'] = $values['section_config']['section_title'];
    $this->configuration['news_limit'] = $values['section_config']['news_limit'];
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

    \Drupal::logger('avt_latest_news_block')->info('Configuration saved: @config', [
      '@config' => print_r($this->configuration, TRUE),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
    // Get latest news from content type
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'news')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->range(0, $config['news_limit'] ?? 4)
      ->accessCheck(FALSE); // Disable access check for admin block
    
    $nids = $query->execute();
    $news_items = [];
    
    if (!empty($nids)) {
      $nodes = Node::loadMultiple($nids);
      
      foreach ($nodes as $node) {
        $news_item = [
          'title' => $node->getTitle(),
          'url' => $node->toUrl()->toString(),
          'thumbnail_image' => '',
          'description' => '',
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
                  $news_item['thumbnail_image'] = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
                }
              }
            } else {
              // It's a File entity
              $news_item['thumbnail_image'] = \Drupal::service('file_url_generator')->generateString($thumbnail_entity->getFileUri());
            }
          }
        }
        
        // Get short description from field_sort_description
        if ($node->hasField('field_sort_description') && !$node->get('field_sort_description')->isEmpty()) {
          $news_item['description'] = $node->get('field_sort_description')->value;
        }
        
        // Get date
        if ($node->hasField('field_date') && !$node->get('field_date')->isEmpty()) {
          $date_value = $node->get('field_date')->value;
          if ($date_value) {
            $news_item['date'] = \Drupal::service('date.formatter')->format(strtotime($date_value), 'custom', 'd/m/y');
          }
        } else {
          // Fallback to node creation date
          $news_item['date'] = \Drupal::service('date.formatter')->format($node->getCreatedTime(), 'custom', 'd/m/y');
        }
        
        $news_items[] = $news_item;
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
      '#theme' => 'avt_latest_news',
      '#section_title' => $config['section_title'] ?? 'Latest News',
      '#section_icon_url' => $section_icon_url,
      '#news_items' => $news_items,
      '#know_more_text' => $config['know_more_text'] ?? 'Know More',
      '#know_more_url' => $config['know_more_url'] ?? '#',
      '#cache' => [
        'max-age' => 3600, // Cache for 1 hour
        'tags' => ['node_list:news'],
      ],
    ];
  }
}
