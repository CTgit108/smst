<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides an 'AVT Footer Contact' Block.
 *
 * @Block(
 *   id = "avt_footer_contact_block",
 *   admin_label = @Translation("AVT Footer Contact Details"),
 *   category = @Translation("AVT Blocks"),
 * )
 */
class AvtFooterContactBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'logo_fid' => '',
      'address' => 'School of Medical Science and Technology, Indian Institute of Technology Kharagpur - 721302, West Bengal',
      'phone' => '+91-3222-282221',
      'fax' => '(03222) 255303, 282221',
      'email' => 'head@smst.iitkgp.ac.in',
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

    $form['logo'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Footer Logo'),
      '#upload_location' => $this->getDateBasedUploadLocation(),
      '#upload_validators' => [
        'FileExtension' => [
          'extensions' => 'png jpg jpeg gif svg',
        ],
        'FileSizeLimit' => [
          'fileLimit' => 5242880, // 5MB max
        ],
      ],
      '#default_value' => !empty($config['logo_fid']) ? [$config['logo_fid']] : [],
      '#description' => $this->t('Upload the footer logo image (PNG, JPG, JPEG, GIF, SVG). Maximum file size: 5MB.'),
    ];

    $form['contact_details'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Contact Details'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['contact_details']['address'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Address'),
      '#default_value' => $config['address'] ?? '',
      '#rows' => 3,
      '#description' => $this->t('Enter the complete address.'),
    ];

    $form['contact_details']['phone'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Phone Number'),
      '#default_value' => $config['phone'] ?? '',
      '#description' => $this->t('Enter the phone number.'),
    ];

    $form['contact_details']['fax'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Fax Number'),
      '#default_value' => $config['fax'] ?? '',
      '#description' => $this->t('Enter the fax number.'),
    ];

    $form['contact_details']['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#default_value' => $config['email'] ?? '',
      '#description' => $this->t('Enter the contact email address.'),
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

    // Handle logo
    $logo_fid = '';
    if (!empty($values['logo'][0])) {
      $file = File::load($values['logo'][0]);
      if ($file) {
        $file->setPermanent();
        $file->save();
        $file_usage->add($file, 'avt_block', 'block', $block_id);
        $logo_fid = $file->id();
      }
    }

    $this->configuration['logo_fid'] = $logo_fid;
    $this->configuration['address'] = $values['contact_details']['address'];
    $this->configuration['phone'] = $values['contact_details']['phone'];
    $this->configuration['fax'] = $values['contact_details']['fax'];
    $this->configuration['email'] = $values['contact_details']['email'];
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
    // Get logo URL
    $logo_url = '';
    if (!empty($config['logo_fid'])) {
      $file = File::load($config['logo_fid']);
      if ($file) {
        $logo_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
      }
    }

    return [
      '#theme' => 'avt_footer_contact',
      '#logo' => $logo_url,
      '#address' => $config['address'] ?? '',
      '#phone' => $config['phone'] ?? '',
      '#fax' => $config['fax'] ?? '',
      '#email' => $config['email'] ?? '',
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
