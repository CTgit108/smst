<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides an 'AVT Stats Counter' Block.
 *
 * @Block(
 *   id = "avt_stats_counter_block",
 *   admin_label = @Translation("AVT Stats Counter & About"),
 *   category = @Translation("AVT Blocks"),
 *   context_definitions = {
 *   }
 * )
 */
class AvtStatsCounterBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'stats' => [],
      'about_title' => 'About SMST',
      'about_icon_fid' => '',
      'about_content' => 'The School of Medical Science and Technology (SMST) at IIT Kharagpur was established in 2001 with a vision to integrate medicine & technology for advancing healthcare.',
      'about_images' => [],
      'button_text' => 'Know More',
      'button_url' => '#',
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

    // Stats section
    $form['stats_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Statistics Counter'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    for ($i = 0; $i < 5; $i++) {
      $form['stats_section']["stat_$i"] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Stat @num', ['@num' => $i + 1]),
        '#collapsible' => TRUE,
        '#collapsed' => FALSE,
      ];
      
      $form['stats_section']["stat_$i"]["count_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Count'),
        '#default_value' => $config['stats'][$i]['count'] ?? '',
      ];
      
      $form['stats_section']["stat_$i"]["label_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Label'),
        '#default_value' => $config['stats'][$i]['label'] ?? '',
      ];
    }

    // About section
    $form['about_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('About Section'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['about_section']['about_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('About Title'),
      '#default_value' => $config['about_title'] ?? '',
    ];

    $form['about_section']['about_icon'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('About Icon'),
      '#upload_location' => $this->getDateBasedUploadLocation(),
      '#upload_validators' => [],
      '#constraints' => [
        'FileExtension' => ['png', 'jpg', 'jpeg', 'gif', 'svg'],
        'FileSizeLimit' => ['maxSize' => '5MB'],
      ],
      '#default_value' => !empty($config['about_icon_fid']) ? [$config['about_icon_fid']] : [],
      '#description' => $this->t('Upload an about icon (PNG, JPG, JPEG, GIF, SVG). Maximum file size: 5MB. Files will be automatically organized in year-month folders like Drupal media uploads.'),
    ];

    $form['about_section']['about_content'] = [
      '#type' => 'textarea',
      '#title' => $this->t('About Content'),
      '#default_value' => $config['about_content'] ?? '',
      '#rows' => 5,
      '#required' => FALSE,
      '#description' => $this->t('Enter the about content for the section.'),
    ];

    // About images
    for ($i = 0; $i < 3; $i++) {
      $form['about_section']["about_image_$i"] = [
        '#type' => 'managed_file',
        '#title' => $this->t('About Image @num', ['@num' => $i + 1]),
        '#upload_location' => $this->getDateBasedUploadLocation(),
        '#upload_validators' => [
          'FileExtension' => [
            'extensions' => 'png jpg jpeg gif',
          ],
          'FileSizeLimit' => [
            'fileLimit' => 5242880, // 5MB max
          ],
        ],
        '#default_value' => !empty($config['about_images'][$i]) ? [$config['about_images'][$i]] : [],
      ];
    }

    $form['about_section']['button_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button Text'),
      '#default_value' => $config['button_text'] ?? '',
    ];

    $form['about_section']['button_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button URL'),
      '#default_value' => $config['button_url'] ?? '',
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
    
    // Debug: Check if about_content is being received from the correct nested structure
    $values = $form_state->getValues();
    if (empty($values['about_section']['about_content'])) {
      \Drupal::logger('avt_block')->warning('About content is empty during validation');
    } else {
      \Drupal::logger('avt_block')->notice('About content received during validation: @content', ['@content' => $values['about_section']['about_content']]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $values = $form_state->getValues();
    
    // Debug: Log all form values to help troubleshoot
    \Drupal::logger('avt_block')->notice('Form values: @values', ['@values' => print_r($values, TRUE)]);
    
    $file_usage = \Drupal::service('file.usage');
    $block_id = $this->getPluginId();

    // Save stats - access from stats_section
    $stats = [];
    for ($i = 0; $i < 5; $i++) {
      $count = $values['stats_section']["stat_$i"]["count_$i"] ?? '';
      $label = $values['stats_section']["stat_$i"]["label_$i"] ?? '';
      if (!empty($count) || !empty($label)) {
        $stats[] = [
          'count' => $count,
          'label' => $label,
        ];
      }
    }

    // Handle about icon - access from nested about_section
    $about_icon_fid = '';
    if (!empty($values['about_section']['about_icon'][0])) {
      $file = File::load($values['about_section']['about_icon'][0]);
      if ($file) {
        $file->setPermanent();
        $file->save();
        $file_usage->add($file, 'avt_block', 'block', $block_id);
        $about_icon_fid = $file->id();
      }
    }

    // Handle about images - access from nested about_section
    $about_images = [];
    for ($i = 0; $i < 3; $i++) {
      if (!empty($values['about_section']["about_image_$i"][0])) {
        $file = File::load($values['about_section']["about_image_$i"][0]);
        if ($file) {
          $file->setPermanent();
          $file->save();
          $file_usage->add($file, 'avt_block', 'block', $block_id);
          $about_images[] = $file->id();
        }
      }
    }

    // Save configuration - access values from nested about_section
    $this->configuration['stats'] = $stats;
    $this->configuration['about_title'] = $values['about_section']['about_title'] ?? '';
    $this->configuration['about_icon_fid'] = $about_icon_fid;
    $this->configuration['about_content'] = $values['about_section']['about_content'] ?? '';
    $this->configuration['about_images'] = $about_images;
    $this->configuration['button_text'] = $values['about_section']['button_text'] ?? '';
    $this->configuration['button_url'] = $values['about_section']['button_url'] ?? '';
    
    // Debug: Log the saved configuration
    \Drupal::logger('avt_block')->notice('Saved configuration: @config', ['@config' => print_r($this->configuration, TRUE)]);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
    // Debug: Log the current configuration
    \Drupal::logger('avt_block')->notice('Build method - Current config: @config', ['@config' => print_r($config, TRUE)]);
    
    // Get about icon URL
    $about_icon_url = '';
    if (!empty($config['about_icon_fid'])) {
      $file = File::load($config['about_icon_fid']);
      if ($file) {
        $about_icon_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
      }
    }

    // Get about images URLs
    $about_image_urls = [];
    foreach ($config['about_images'] ?? [] as $fid) {
      if (!empty($fid)) {
        $file = File::load($fid);
        if ($file) {
          $about_image_urls[] = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        }
      }
    }

    // Debug: Log what stats are being passed to template
    $stats = $config['stats'] ?? [];
    \Drupal::logger('avt_block')->notice('Build method - Stats being passed to template: @stats', ['@stats' => print_r($stats, TRUE)]);

    return [
      '#theme' => 'avt_stats_counter',
      '#stats' => $stats,
      '#about_title' => $config['about_title'] ?? '',
      '#about_icon' => $about_icon_url,
      '#about_content' => $config['about_content'] ?? '',
      '#about_images' => $about_image_urls,
      '#button_text' => $config['button_text'] ?? '',
      '#button_url' => $config['button_url'] ?? '',
      '#cache' => [
        'max-age' => 0, // Disable caching temporarily for testing
        'contexts' => ['url.path'],
        'tags' => ['config:block.block.' . $this->getPluginId()],
      ],
    ];
  }

}
