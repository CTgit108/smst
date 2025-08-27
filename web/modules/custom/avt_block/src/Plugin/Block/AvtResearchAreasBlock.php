<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides an 'AVT Research Areas' Block.
 *
 * @Block(
 *   id = "avt_research_areas_block",
 *   admin_label = @Translation("AVT Research Areas"),
 *   category = @Translation("AVT Blocks"),
 * )
 */
class AvtResearchAreasBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'title' => 'Research Areas',
      'title_icon_fid' => '',
      'slider_images' => [],
      'research_links' => [],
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
      '#upload_location' => 'public://research/',
      '#upload_validators' => [
        'FileExtension' => ['extensions' => 'png jpg jpeg gif svg'],
        'FileSizeLimit' => ['fileLimit' => 5242880],
      ],
      '#default_value' => !empty($config['title_icon_fid']) ? [$config['title_icon_fid']] : [],
    ];

    // Slider images
    $form['slider_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Research Slider Images'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    for ($i = 0; $i < 6; $i++) {
      $form['slider_section']["slider_image_$i"] = [
        '#type' => 'managed_file',
        '#title' => $this->t('Slider Image @num', ['@num' => $i + 1]),
        '#upload_location' => 'public://research/',
        '#upload_validators' => [
          'FileExtension' => ['extensions' => 'png jpg jpeg gif'],
          'FileSizeLimit' => ['fileLimit' => 5242880],
        ],
        '#default_value' => !empty($config['slider_images'][$i]) ? [$config['slider_images'][$i]] : [],
      ];
    }

    // Research links
    $form['links_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Research Links'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $research_links = $config['research_links'] ?? [];
    $total_links = count($research_links) > 0 ? count($research_links) + 5 : 10;

    for ($i = 0; $i < $total_links; $i++) {
      $form['links_section']["link_$i"] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Link @num', ['@num' => $i + 1]),
        '#collapsible' => TRUE,
        '#collapsed' => TRUE,
      ];
      
      $form['links_section']["link_$i"]["link_text_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Link Text'),
        '#default_value' => $research_links[$i]['text'] ?? '',
      ];
      
      $form['links_section']["link_$i"]["link_url_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Link URL'),
        '#default_value' => $research_links[$i]['url'] ?? '',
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

    // Handle slider images
    $slider_images = [];
    for ($i = 0; $i < 6; $i++) {
      if (!empty($values["slider_image_$i"][0])) {
        $file = File::load($values["slider_image_$i"][0]);
        if ($file) {
          $file->setPermanent();
          $file->save();
          $file_usage->add($file, 'avt_block', 'block', $block_id);
          $slider_images[] = $file->id();
        }
      }
    }

    // Handle research links
    $research_links = [];
    for ($i = 0; $i < 50; $i++) {
      if (!empty($values["link_text_$i"])) {
        $research_links[] = [
          'text' => $values["link_text_$i"],
          'url' => $values["link_url_$i"] ?? '#',
        ];
      }
    }

    $this->configuration['title'] = $values['title'];
    $this->configuration['title_icon_fid'] = $title_icon_fid;
    $this->configuration['slider_images'] = $slider_images;
    $this->configuration['research_links'] = $research_links;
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

    // Get slider images URLs
    $slider_image_urls = [];
    foreach ($config['slider_images'] ?? [] as $fid) {
      if (!empty($fid)) {
        $file = File::load($fid);
        if ($file) {
          $slider_image_urls[] = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        }
      }
    }

    return [
      '#theme' => 'avt_research_areas',
      '#title' => $config['title'] ?? '',
      '#title_icon' => $title_icon_url,
      '#slider_images' => $slider_image_urls,
      '#research_links' => $config['research_links'] ?? [],
      '#button_text' => $config['button_text'] ?? '',
      '#button_url' => $config['button_url'] ?? '',
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
