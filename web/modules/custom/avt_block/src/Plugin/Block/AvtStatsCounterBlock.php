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
 * )
 */
class AvtStatsCounterBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'stats' => [
        ['count' => '118', 'label' => 'Student'],
        ['count' => '42899', 'label' => 'Faculty'],
        ['count' => '85', 'label' => 'Placement'],
        ['count' => '56080', 'label' => 'Research Area'],
        ['count' => '3590', 'label' => 'Project'],
      ],
      'about_title' => 'About SMST',
      'about_icon_fid' => '',
      'about_content' => 'The School of Medical Science and Technology (SMST) at IIT Kharagpur was established in 2001 with a vision to integrate medicine & technology for advancing healthcare.',
      'about_images' => [],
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
      '#upload_location' => 'public://about/',
      '#upload_validators' => [
        'FileExtension' => ['extensions' => 'png jpg jpeg gif svg'],
        'FileSizeLimit' => ['fileLimit' => 5242880],
      ],
      '#default_value' => !empty($config['about_icon_fid']) ? [$config['about_icon_fid']] : [],
    ];

    $form['about_section']['about_content'] = [
      '#type' => 'textarea',
      '#title' => $this->t('About Content'),
      '#default_value' => $config['about_content'] ?? '',
      '#rows' => 5,
    ];

    // About images
    for ($i = 0; $i < 3; $i++) {
      $form['about_section']["about_image_$i"] = [
        '#type' => 'managed_file',
        '#title' => $this->t('About Image @num', ['@num' => $i + 1]),
        '#upload_location' => 'public://about/',
        '#upload_validators' => [
          'FileExtension' => ['extensions' => 'png jpg jpeg gif'],
          'FileSizeLimit' => ['fileLimit' => 5242880],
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
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $values = $form_state->getValues();
    
    $file_usage = \Drupal::service('file.usage');
    $block_id = $this->getPluginId();

    // Save stats
    $stats = [];
    for ($i = 0; $i < 5; $i++) {
      if (!empty($values["count_$i"]) || !empty($values["label_$i"])) {
        $stats[] = [
          'count' => $values["count_$i"] ?? '',
          'label' => $values["label_$i"] ?? '',
        ];
      }
    }

    // Handle about icon
    $about_icon_fid = '';
    if (!empty($values['about_icon'][0])) {
      $file = File::load($values['about_icon'][0]);
      if ($file) {
        $file->setPermanent();
        $file->save();
        $file_usage->add($file, 'avt_block', 'block', $block_id);
        $about_icon_fid = $file->id();
      }
    }

    // Handle about images
    $about_images = [];
    for ($i = 0; $i < 3; $i++) {
      if (!empty($values["about_image_$i"][0])) {
        $file = File::load($values["about_image_$i"][0]);
        if ($file) {
          $file->setPermanent();
          $file->save();
          $file_usage->add($file, 'avt_block', 'block', $block_id);
          $about_images[] = $file->id();
        }
      }
    }

    $this->configuration['stats'] = $stats;
    $this->configuration['about_title'] = $values['about_title'];
    $this->configuration['about_icon_fid'] = $about_icon_fid;
    $this->configuration['about_content'] = $values['about_content'];
    $this->configuration['about_images'] = $about_images;
    $this->configuration['button_text'] = $values['button_text'];
    $this->configuration['button_url'] = $values['button_url'];
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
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

    return [
      '#theme' => 'avt_stats_counter',
      '#stats' => $config['stats'] ?? [],
      '#about_title' => $config['about_title'] ?? '',
      '#about_icon' => $about_icon_url,
      '#about_content' => $config['about_content'] ?? '',
      '#about_images' => $about_image_urls,
      '#button_text' => $config['button_text'] ?? '',
      '#button_url' => $config['button_url'] ?? '',
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
