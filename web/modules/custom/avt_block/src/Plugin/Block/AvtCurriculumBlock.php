<?php

namespace Drupal\avt_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;

/**
 * Provides an 'AVT Curriculum' Block.
 *
 * @Block(
 *   id = "avt_curriculum_block",
 *   admin_label = @Translation("AVT Curriculum Tabs"),
 *   category = @Translation("AVT Blocks"),
 * )
 */
class AvtCurriculumBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'curriculum_tabs' => [
        [
          'tab_id' => 'mst',
          'tab_title' => 'MEDICAL SCIENCE AND TECHNOLOGY',
          'content_title' => 'MEDICAL SCIENCE AND TECHNOLOGY',
          'pdf_fid' => '',
          'iframe_height' => '800px',
          'active' => TRUE,
        ],
        [
          'tab_id' => 'mii',
          'tab_title' => 'MEDICAL IMAGING AND INFORMATICS',
          'content_title' => 'MEDICAL IMAGING AND INFORMATICS',
          'pdf_fid' => '',
          'iframe_height' => '800px',
          'active' => FALSE,
        ],
        [
          'tab_id' => 'bme',
          'tab_title' => 'BIOMEDICAL ENGINEERING',
          'content_title' => 'BIOMEDICAL ENGINEERING',
          'pdf_fid' => '',
          'iframe_height' => '800px',
          'active' => FALSE,
        ],
      ],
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

    $form['curriculum_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Curriculum Tabs'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $curriculum_tabs = $config['curriculum_tabs'] ?? [];
    $total_tabs = count($curriculum_tabs) > 0 ? count($curriculum_tabs) + 2 : 5;

    for ($i = 0; $i < $total_tabs; $i++) {
      $tab = $curriculum_tabs[$i] ?? [];
      $is_existing = isset($curriculum_tabs[$i]) && !empty($tab);
      
      $form['curriculum_section']["tab_$i"] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Tab @num', ['@num' => $i + 1]),
        '#collapsible' => TRUE,
        '#collapsed' => !$is_existing,
      ];
      
      $form['curriculum_section']["tab_$i"]["tab_id_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Tab ID'),
        '#default_value' => $tab['tab_id'] ?? '',
        '#description' => $this->t('Unique identifier for the tab (e.g., mst, mii, bme)'),
      ];
      
      $form['curriculum_section']["tab_$i"]["tab_title_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Tab Title'),
        '#default_value' => $tab['tab_title'] ?? '',
        '#description' => $this->t('Title shown on the tab button'),
      ];
      
      $form['curriculum_section']["tab_$i"]["content_title_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Content Title'),
        '#default_value' => $tab['content_title'] ?? '',
        '#description' => $this->t('Title shown in the tab content area'),
      ];
      
      $form['curriculum_section']["tab_$i"]["pdf_file_$i"] = [
        '#type' => 'managed_file',
        '#title' => $this->t('PDF File'),
        '#upload_location' => $this->getDateBasedUploadLocation(),
        '#upload_validators' => [],
        '#constraints' => [
          'FileExtension' => ['pdf'],
          'FileSizeLimit' => ['maxSize' => '50MB'],
        ],
        '#default_value' => !empty($tab['pdf_fid']) ? [$tab['pdf_fid']] : [],
        '#description' => $this->t('Upload the PDF file for this curriculum tab. Maximum file size: 50MB. Files will be automatically organized in year-month folders like Drupal media uploads.'),
      ];
      
      $form['curriculum_section']["tab_$i"]["iframe_height_$i"] = [
        '#type' => 'textfield',
        '#title' => $this->t('iframe Height'),
        '#default_value' => $tab['iframe_height'] ?? '800px',
        '#description' => $this->t('Height of the PDF viewer (e.g., 800px)'),
      ];
      
      $form['curriculum_section']["tab_$i"]["active_$i"] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Set as Active Tab'),
        '#default_value' => $tab['active'] ?? FALSE,
        '#description' => $this->t('Check to make this the default active tab'),
      ];
      
      if ($is_existing) {
        $form['curriculum_section']["tab_$i"]["delete_$i"] = [
          '#type' => 'checkbox',
          '#title' => $this->t('Delete this tab'),
        ];
      }
    }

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
    
    $file_usage = \Drupal::service('file.usage');
    $block_id = $this->getPluginId();

    $curriculum_tabs = [];
    $active_count = 0;
    
    for ($i = 0; $i < 50; $i++) {
      if (isset($values["delete_$i"]) && $values["delete_$i"]) {
        continue; // Skip deleted tabs
      }
      
      if (!empty($values["tab_id_$i"]) || !empty($values["tab_title_$i"])) {
        $pdf_fid = '';
        if (!empty($values["pdf_file_$i"][0])) {
          $file = File::load($values["pdf_file_$i"][0]);
          if ($file) {
            $file->setPermanent();
            $file->save();
            $file_usage->add($file, 'avt_block', 'block', $block_id);
            $pdf_fid = $file->id();
          }
        }
        
        $is_active = !empty($values["active_$i"]);
        
        // If this is the first tab and no active tab is set, make it active
        if (empty($curriculum_tabs) && $active_count === 0) {
          $is_active = TRUE;
        }
        
        // Ensure only one active tab
        if ($is_active) {
          if ($active_count === 0) {
            $active_count++;
          } else {
            $is_active = FALSE;
          }
        }
        
        $curriculum_tabs[] = [
          'tab_id' => $values["tab_id_$i"] ?? '',
          'tab_title' => $values["tab_title_$i"] ?? '',
          'content_title' => $values["content_title_$i"] ?? '',
          'pdf_fid' => $pdf_fid,
          'iframe_height' => $values["iframe_height_$i"] ?? '800px',
          'active' => $is_active,
        ];
      }
    }
    
    // If no active tab was set, make the first one active
    if ($active_count === 0 && !empty($curriculum_tabs)) {
      $curriculum_tabs[0]['active'] = TRUE;
    }

    $this->configuration['curriculum_tabs'] = $curriculum_tabs;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();
    
    $processed_tabs = [];
    foreach ($config['curriculum_tabs'] ?? [] as $tab) {
      $pdf_url = '';
      if (!empty($tab['pdf_fid'])) {
        $file = File::load($tab['pdf_fid']);
        if ($file) {
          $pdf_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        }
      }
      
      $processed_tabs[] = [
        'tab_id' => $tab['tab_id'] ?? '',
        'tab_title' => $tab['tab_title'] ?? '',
        'content_title' => $tab['content_title'] ?? '',
        'pdf_url' => $pdf_url,
        'iframe_height' => $tab['iframe_height'] ?? '800px',
        'active' => $tab['active'] ?? FALSE,
      ];
    }

    return [
      '#theme' => 'avt_curriculum',
      '#curriculum_tabs' => $processed_tabs,
      '#cache' => [
        'max-age' => 3600,
      ],
    ];
  }

}
