<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides an 'AVT HOD Desk' Block.
 *
 * @Block(
 *   id = "avt_hod_desk_block",
 *   admin_label = @Translation("AVT HOD's Desk"),
 *   category = @Translation("AVT Blocks"),
 * )
 */
class AvtHodDeskBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'title' => "HOD's Desk",
      'title_icon_fid' => '',
      'description' => 'BioMEMS is a rapidly advancing, interdisciplinary research field for the creation and development of new methods/systems to effectively process or manipulate biological materials with electronic devices and components. Giving a prior importance to the biomedical sensing research, an interdisciplinary R&D work at the School of Medical Science and Technology, IIT Kharagpur has been initiated to promote MEMS and Biosensor activity that encompasses design, fabrication, and engineering of biomedical & microfluidic.',
      'hod_name' => 'Dr. Soumen Das',
      'hod_designation' => 'Chairman (Head), SMST, IIT Kgp',
      'hod_image_fid' => '',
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

    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#default_value' => $config['description'] ?? '',
      '#rows' => 6,
    ];

    $form['hod_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('HOD Name'),
      '#default_value' => $config['hod_name'] ?? '',
    ];

    $form['hod_designation'] = [
      '#type' => 'textfield',
      '#title' => $this->t('HOD Designation'),
      '#default_value' => $config['hod_designation'] ?? '',
    ];

    $form['hod_image'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('HOD Image'),
      '#upload_location' => $this->getDateBasedUploadLocation(),
      '#upload_validators' => [
        'FileExtension' => [
          'extensions' => 'png jpg jpeg gif',
        ],
        'FileSizeLimit' => [
          'fileLimit' => 5242880, // 5MB max
        ],
      ],
      '#default_value' => !empty($config['hod_image_fid']) ? [$config['hod_image_fid']] : [],
    ];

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

    // Handle HOD image
    $hod_image_fid = '';
    if (!empty($values['hod_image'][0])) {
      $file = File::load($values['hod_image'][0]);
      if ($file) {
        $file->setPermanent();
        $file->save();
        $file_usage->add($file, 'avt_block', 'block', $block_id);
        $hod_image_fid = $file->id();
      }
    }

    $this->configuration['title'] = $values['title'];
    $this->configuration['title_icon_fid'] = $title_icon_fid;
    $this->configuration['description'] = $values['description'];
    $this->configuration['hod_name'] = $values['hod_name'];
    $this->configuration['hod_designation'] = $values['hod_designation'];
    $this->configuration['hod_image_fid'] = $hod_image_fid;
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

    // Get HOD image URL
    $hod_image_url = '';
    if (!empty($config['hod_image_fid'])) {
      $file = File::load($config['hod_image_fid']);
      if ($file) {
        $hod_image_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
      }
    }

    return [
      '#theme' => 'avt_hod_desk',
      '#title' => $config['title'] ?? '',
      '#title_icon' => $title_icon_url,
      '#description' => $config['description'] ?? '',
      '#hod_name' => $config['hod_name'] ?? '',
      '#hod_designation' => $config['hod_designation'] ?? '',
      '#hod_image' => $hod_image_url,
      '#button_text' => $config['button_text'] ?? '',
      '#button_url' => $config['button_url'] ?? '',
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
