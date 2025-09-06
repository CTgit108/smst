<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides an 'AVT Academic Programs' Block.
 *
 * @Block(
 *   id = "avt_academic_programs_block",
 *   admin_label = @Translation("AVT Academic Programs"),
 *   category = @Translation("AVT Blocks"),
 * )
 */
class AvtAcademicProgramsBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'title' => 'Academic Program',
      'title_icon_fid' => '',
      'programs' => [],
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
    return 'public://' . date('Y-m') . '/';
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    $config = $this->getConfiguration();

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Section Title'),
      '#default_value' => $config['title'] ?? '',
    ];

    $form['title_icon'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Title Icon'),
      '#upload_location' => $this->getDateBasedUploadLocation(),
      '#upload_validators' => [
        'FileExtension' => [
          'extensions' => 'png jpg jpeg gif svg',
        ],
        'FileSizeLimit' => [
          'fileLimit' => 5242880, // 5MB max
        ],
      ],
      '#default_value' => !empty($config['title_icon_fid']) ? [$config['title_icon_fid']] : [],
      '#description' => $this->t('Upload a title icon (PNG, JPG, JPEG, GIF, SVG). Maximum file size: 5MB. Files will be organized in date-based folders.'),
    ];

    // Programs section
    $form['programs_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Academic Programs'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    // Show up to 8 program fields
    for ($i = 0; $i < 8; $i++) {
      $form['programs_section']["program_$i"] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Program @num', ['@num' => $i + 1]),
        '#collapsible' => TRUE,
        '#collapsed' => !isset($config['programs'][$i]),
      ];
      
      $form['programs_section']["program_$i"]["program_title_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Program Title'),
        '#default_value' => $config['programs'][$i]['title'] ?? '',
      ];
      
      $form['programs_section']["program_$i"]["program_url_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Program URL'),
        '#default_value' => $config['programs'][$i]['url'] ?? '',
      ];

      $form['programs_section']["program_$i"]["program_icon_$i"] = [
        '#type' => 'managed_file',
        '#title' => $this->t('Program Icon'),
        '#upload_location' => $this->getDateBasedUploadLocation(),
        '#upload_validators' => [
          'FileExtension' => [
            'extensions' => 'png jpg jpeg gif svg',
          ],
          'FileSizeLimit' => [
            'fileLimit' => 2097152, // 2MB max
          ],
        ],
        '#default_value' => !empty($config['programs'][$i]['icon_fid']) ? [$config['programs'][$i]['icon_fid']] : [],
        '#description' => $this->t('Upload a program icon (PNG, JPG, JPEG, GIF, SVG). Maximum file size: 2MB.'),
      ];
    }

    $form['button_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button Text'),
      '#default_value' => $config['button_text'] ?? '',
    ];

    $form['button_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button URL'),
      '#default_value' => $config['button_url'] ?? '',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $values = $form_state->getValues();
    
    // Debug: Log all form values
    \Drupal::logger('avt_block')->notice('Academic Programs - Form values: @values', ['@values' => print_r($values, TRUE)]);
    
    $file_usage = \Drupal::service('file.usage');
    $block_id = $this->getPluginId();

    // Handle title icon
    $title_icon_fid = '';
    if (!empty($values['title_icon'][0])) {
      $file = File::load($values['title_icon'][0]);
      if ($file) {
        $file->setPermanent();
        $file->save();
        $file_usage->add($file, 'avt_block', 'block', $block_id);
        $title_icon_fid = $file->id();
      }
    }

    // Handle programs - access from nested programs_section
    $programs = [];
    for ($i = 0; $i < 8; $i++) {
      $program_title = $values['programs_section']["program_$i"]["program_title_$i"] ?? '';
      $program_url = $values['programs_section']["program_$i"]["program_url_$i"] ?? '';
      
      if (!empty($program_title)) {
        $icon_fid = '';
        if (!empty($values['programs_section']["program_$i"]["program_icon_$i"][0])) {
          $file = File::load($values['programs_section']["program_$i"]["program_icon_$i"][0]);
          if ($file) {
            $file->setPermanent();
            $file->save();
            $file_usage->add($file, 'avt_block', 'block', $block_id);
            $icon_fid = $file->id();
          }
        }
        
        $programs[] = [
          'title' => $program_title,
          'url' => !empty($program_url) ? $program_url : '#',
          'icon_fid' => $icon_fid,
        ];
      }
    }

    $this->configuration['title'] = $values['title'] ?? '';
    $this->configuration['title_icon_fid'] = $title_icon_fid;
    $this->configuration['programs'] = $programs;
    $this->configuration['button_text'] = $values['button_text'] ?? '';
    $this->configuration['button_url'] = $values['button_url'] ?? '';
    
    // Debug: Log the saved configuration
    \Drupal::logger('avt_block')->notice('Academic Programs - Saved configuration: @config', ['@config' => print_r($this->configuration, TRUE)]);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
    // Debug: Log the current configuration
    \Drupal::logger('avt_block')->notice('Academic Programs - Build method config: @config', ['@config' => print_r($config, TRUE)]);
    
    // Get title icon URL
    $title_icon_url = '';
    if (!empty($config['title_icon_fid'])) {
      $file = File::load($config['title_icon_fid']);
      if ($file) {
        $title_icon_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
      }
    }

    // Process programs and get icon URLs
    $processed_programs = [];
    foreach ($config['programs'] ?? [] as $program) {
      $icon_url = '';
      if (!empty($program['icon_fid'])) {
        $file = File::load($program['icon_fid']);
        if ($file) {
          $icon_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        }
      }
      
      $processed_programs[] = [
        'title' => $program['title'] ?? '',
        'url' => $program['url'] ?? '#',
        'icon' => $icon_url,
      ];
    }

    // Debug: Log what programs are being passed to template
    \Drupal::logger('avt_block')->notice('Academic Programs - Programs being passed to template: @programs', ['@programs' => print_r($processed_programs, TRUE)]);

    return [
      '#theme' => 'avt_academic_programs',
      '#title' => $config['title'] ?? '',
      '#title_icon' => $title_icon_url,
      '#programs' => $processed_programs,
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
