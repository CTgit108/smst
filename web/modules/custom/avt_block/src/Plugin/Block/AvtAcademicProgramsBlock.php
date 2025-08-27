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
      'programs' => [
        [
          'title' => 'Doctoral Degree: Ph.D',
          'url' => '#',
          'icon_fid' => '',
        ],
        [
          'title' => 'Joint MSc-PhD Programs in Medical Physics: MSc-PhD',
          'url' => '#',
          'icon_fid' => '',
        ],
        [
          'title' => 'Joint MSc-PhD Programs in Molecular Medical Microbiology: MSc-PhD',
          'url' => '#',
          'icon_fid' => '',
        ],
        [
          'title' => 'Joint MSc-PhD Programs in Nuclear Medicine: MSc-PhD',
          'url' => '#',
          'icon_fid' => '',
        ],
        [
          'title' => 'Master in Medical Science and Technology: MMST',
          'url' => '#',
          'icon_fid' => '',
        ],
        [
          'title' => 'Master of Science: MS',
          'url' => '#',
          'icon_fid' => '',
        ],
        [
          'title' => 'Medical imaging and Image analysis: M.Tech',
          'url' => '#',
          'icon_fid' => '',
        ],
      ],
      'button_text' => 'Know More',
      'button_url' => '#',
    ] + parent::defaultConfiguration();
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
      '#upload_location' => 'public://academic/',
      '#upload_validators' => [
        'FileExtension' => ['extensions' => 'png jpg jpeg gif svg'],
        'FileSizeLimit' => ['fileLimit' => 5242880],
      ],
      '#default_value' => !empty($config['title_icon_fid']) ? [$config['title_icon_fid']] : [],
    ];

    // Programs section
    $form['programs_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Academic Programs'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $programs = $config['programs'] ?? [];
    $total_programs = count($programs) > 0 ? count($programs) + 2 : 10;

    for ($i = 0; $i < $total_programs; $i++) {
      $form['programs_section']["program_$i"] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Program @num', ['@num' => $i + 1]),
        '#collapsible' => TRUE,
        '#collapsed' => !isset($programs[$i]),
      ];
      
      $form['programs_section']["program_$i"]["program_title_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Program Title'),
        '#default_value' => $programs[$i]['title'] ?? '',
      ];
      
      $form['programs_section']["program_$i"]["program_url_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Program URL'),
        '#default_value' => $programs[$i]['url'] ?? '',
      ];

      $form['programs_section']["program_$i"]["program_icon_$i"] = [
        '#type' => 'managed_file',
        '#title' => $this->t('Program Icon'),
        '#upload_location' => 'public://academic/',
        '#upload_validators' => [
          'FileExtension' => ['extensions' => 'png jpg jpeg gif svg'],
          'FileSizeLimit' => ['fileLimit' => 2097152],
        ],
        '#default_value' => !empty($programs[$i]['icon_fid']) ? [$programs[$i]['icon_fid']] : [],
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

    // Handle programs
    $programs = [];
    for ($i = 0; $i < 50; $i++) {
      if (!empty($values["program_title_$i"])) {
        $icon_fid = '';
        if (!empty($values["program_icon_$i"][0])) {
          $file = File::load($values["program_icon_$i"][0]);
          if ($file) {
            $file->setPermanent();
            $file->save();
            $file_usage->add($file, 'avt_block', 'block', $block_id);
            $icon_fid = $file->id();
          }
        }
        
        $programs[] = [
          'title' => $values["program_title_$i"],
          'url' => $values["program_url_$i"] ?? '#',
          'icon_fid' => $icon_fid,
        ];
      }
    }

    $this->configuration['title'] = $values['title'];
    $this->configuration['title_icon_fid'] = $title_icon_fid;
    $this->configuration['programs'] = $programs;
    $this->configuration['button_text'] = $values['button_text'];
    $this->configuration['button_url'] = $values['button_url'];
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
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

    return [
      '#theme' => 'avt_academic_programs',
      '#title' => $config['title'] ?? '',
      '#title_icon' => $title_icon_url,
      '#programs' => $processed_programs,
      '#button_text' => $config['button_text'] ?? '',
      '#button_url' => $config['button_url'] ?? '',
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
