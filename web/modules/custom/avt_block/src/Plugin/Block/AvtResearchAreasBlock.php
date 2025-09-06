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
      '#description' => $this->t('Upload a title icon (PNG, JPG, JPEG, GIF, SVG). Maximum file size: 5MB.'),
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
        '#upload_location' => $this->getDateBasedUploadLocation(),
        '#upload_validators' => [
          'FileExtension' => [
            'extensions' => 'png jpg jpeg gif',
          ],
          'FileSizeLimit' => [
            'fileLimit' => 5242880, // 5MB max
          ],
        ],
        '#default_value' => !empty($config['slider_images'][$i]) ? [$config['slider_images'][$i]] : [],
        '#description' => $this->t('Upload slider image (PNG, JPG, JPEG, GIF). Maximum file size: 5MB.'),
      ];
    }

    // Research links
    $form['links_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Research Links'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    // Change from 10 to 7 research links
    for ($i = 0; $i < 7; $i++) {
      $form['links_section']["link_$i"] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Link @num', ['@num' => $i + 1]),
        '#collapsible' => TRUE,
        '#collapsed' => TRUE,
      ];
      
      $form['links_section']["link_$i"]["link_text_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Link Text'),
        '#default_value' => $config['research_links'][$i]['text'] ?? '',
      ];
      
      $form['links_section']["link_$i"]["link_url_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Link URL'),
        '#default_value' => $config['research_links'][$i]['url'] ?? '',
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
    \Drupal::logger('avt_block')->notice('Research Areas - Form values: @values', ['@values' => print_r($values, TRUE)]);
    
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

    // Handle slider images - access from nested slider_section
    $slider_images = [];
    for ($i = 0; $i < 6; $i++) {
      if (!empty($values['slider_section']["slider_image_$i"][0])) {
        $file = File::load($values['slider_section']["slider_image_$i"][0]);
        if ($file) {
          $file->setPermanent();
          $file->save();
          $file_usage->add($file, 'avt_block', 'block', $block_id);
          $slider_images[] = $file->id();
        }
      }
    }

    // Handle research links - access from nested links_section (change to 7)
    $research_links = [];
    for ($i = 0; $i < 7; $i++) {
      $link_text = $values['links_section']["link_$i"]["link_text_$i"] ?? '';
      $link_url = $values['links_section']["link_$i"]["link_url_$i"] ?? '';
      
      if (!empty($link_text)) {
        $research_links[] = [
          'text' => $link_text,
          'url' => !empty($link_url) ? $link_url : '#',
        ];
      }
    }

    $this->configuration['title'] = $values['title'] ?? '';
    $this->configuration['title_icon_fid'] = $title_icon_fid;
    $this->configuration['slider_images'] = $slider_images;
    $this->configuration['research_links'] = $research_links;
    $this->configuration['button_text'] = $values['button_text'] ?? '';
    $this->configuration['button_url'] = $values['button_url'] ?? '';
    
    // Debug: Log the saved configuration
    \Drupal::logger('avt_block')->notice('Research Areas - Saved configuration: @config', ['@config' => print_r($this->configuration, TRUE)]);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
    // Debug: Log the current configuration
    \Drupal::logger('avt_block')->notice('Research Areas - Build method config: @config', ['@config' => print_r($config, TRUE)]);
    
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

    // Debug: Log what research links are being passed to template
    $research_links = $config['research_links'] ?? [];
    \Drupal::logger('avt_block')->notice('Research Areas - Research links being passed to template: @links', ['@links' => print_r($research_links, TRUE)]);

    return [
      '#theme' => 'avt_research_areas',
      '#title' => $config['title'] ?? '',
      '#title_icon' => $title_icon_url,
      '#slider_images' => $slider_image_urls,
      '#research_links' => $research_links,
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
