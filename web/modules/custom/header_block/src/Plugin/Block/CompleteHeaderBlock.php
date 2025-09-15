<?php

namespace Drupal\header_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Menu\MenuLinkTreeInterface;
use Drupal\Core\Menu\MenuTreeParameters;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\file\Entity\File;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'Complete Header' Block.
 *
 * @Block(
 *   id = "complete_header_block",
 *   admin_label = @Translation("Complete Header"),
 *   category = @Translation("Custom"),
 * )
 */
class CompleteHeaderBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The menu link tree service.
   *
   * @var \Drupal\Core\Menu\MenuLinkTreeInterface
   */
  protected $menuTree;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a new CompleteHeaderBlock instance.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, MenuLinkTreeInterface $menu_tree, ConfigFactoryInterface $config_factory) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->menuTree = $menu_tree;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('menu.link_tree'),
      $container->get('config.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'social_links' => [],
      'contact_links' => [],
      'logo_fid' => '',
      'site_name' => 'SMST',
      'menu_name' => 'main',
      'search_enabled' => TRUE,
    ] + parent::defaultConfiguration();
  }

  /**
   * Available social media platforms with their default icons.
   */
  protected function getSocialPlatforms() {
    return [
      'facebook' => ['label' => 'Facebook', 'icon' => 'bi-facebook'],
      'instagram' => ['label' => 'Instagram', 'icon' => 'bi-instagram'],
      'twitter' => ['label' => 'Twitter/X', 'icon' => 'bi-twitter-x'],
      'linkedin' => ['label' => 'LinkedIn', 'icon' => 'bi-linkedin'],
      'youtube' => ['label' => 'YouTube', 'icon' => 'bi-youtube'],
      'whatsapp' => ['label' => 'WhatsApp', 'icon' => 'bi-whatsapp'],
      'telegram' => ['label' => 'Telegram', 'icon' => 'bi-telegram'],
      'pinterest' => ['label' => 'Pinterest', 'icon' => 'bi-pinterest'],
      'snapchat' => ['label' => 'Snapchat', 'icon' => 'bi-snapchat'],
      'tiktok' => ['label' => 'TikTok', 'icon' => 'bi-tiktok'],
      'custom' => ['label' => 'Custom Platform', 'icon' => 'bi-link-45deg'],
    ];
  }

  /**
   * Available contact types with their default icons.
   */
  protected function getContactTypes() {
    return [
      'phone' => ['label' => 'Phone', 'icon' => 'bi-telephone-forward'],
      'mobile' => ['label' => 'Mobile', 'icon' => 'bi-phone'],
      'fax' => ['label' => 'Fax', 'icon' => 'bi-printer'],
      'email' => ['label' => 'Email', 'icon' => 'bi-envelope'],
      'address' => ['label' => 'Address', 'icon' => 'bi-geo-alt'],
      'website' => ['label' => 'Website', 'icon' => 'bi-globe'],
      'custom' => ['label' => 'Custom Contact', 'icon' => 'bi-info-circle'],
    ];
  }

  /**
   * Gets the date-based upload location like Drupal media.
   *
   * @return string
   *   The upload location path.
   */
  private function getUploadLocation() {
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
      \Drupal::logger('header_block')->error('Could not create upload directory: @dir', ['@dir' => $upload_location]);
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

    // Logo Upload Section
    $form['logo_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Logo Settings'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['logo_section']['logo_upload'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Upload Logo'),
      '#upload_location' => $this->getUploadLocation(),
      '#upload_validators' => [],
      '#constraints' => [
        'FileExtension' => ['jpg', 'jpeg', 'png', 'gif', 'svg'],
        'FileSizeLimit' => ['maxSize' => '2MB'],
      ],
      '#default_value' => !empty($config['logo_fid']) ? [$config['logo_fid']] : [],
      '#description' => $this->t('Upload a logo image (PNG, JPG, JPEG, GIF, SVG). Maximum file size: 2MB. Files will be automatically organized in year-month folders like Drupal media uploads.'),
    ];

    $form['logo_section']['site_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Site Name'),
      '#default_value' => $config['site_name'] ?? 'SMST',
      '#description' => $this->t('Site name to display if no logo is uploaded.'),
    ];

    // Menu Selection
    $form['menu_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Menu Settings'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $menu_options = [];
    $menus = \Drupal::entityTypeManager()->getStorage('menu')->loadMultiple();
    foreach ($menus as $menu_id => $menu) {
      $menu_options[$menu_id] = $menu->label();
    }

    $form['menu_section']['menu_name'] = [
      '#type' => 'select',
      '#title' => $this->t('Menu to Display'),
      '#options' => $menu_options,
      '#default_value' => $config['menu_name'] ?? 'main',
      '#description' => $this->t('Select which menu to display in the header.'),
    ];

    $form['menu_section']['search_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Search'),
      '#default_value' => $config['search_enabled'] ?? TRUE,
      '#description' => $this->t('Show search icon and popup in the header.'),
    ];

    // Social Media Links Section
    $form['social_media'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Social Media Links'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    // Get social links from actual configuration
    $social_links = $this->configuration['social_links'] ?? [];
    
    $form['social_media']['social_links'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Platform'),
        $this->t('URL'),
        $this->t('Icon Class'),
        $this->t('Label'),
        $this->t('Delete'),
      ],
      '#empty' => $this->t('No social media links configured.'),
    ];

    // Add existing social links
    foreach ($social_links as $index => $link) {
      $form['social_media']['social_links'][$index] = $this->buildSocialLinkRow($link, $index, TRUE);
    }

    // Always add an empty row for new entries
    $new_index = count($social_links);
    $form['social_media']['social_links'][$new_index] = $this->buildSocialLinkRow([], $new_index, FALSE);

    // Contact Information Section
    $form['contact_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Contact Information'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    // Get contact links from actual configuration
    $contact_links = $this->configuration['contact_links'] ?? [];
    
    $form['contact_info']['contact_links'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Type'),
        $this->t('Value'),
        $this->t('Icon Class'),
        $this->t('Label'),
        $this->t('Delete'),
      ],
      '#empty' => $this->t('No contact information configured.'),
    ];

    // Add existing contact links with delete checkboxes
    foreach ($contact_links as $index => $link) {
      $form['contact_info']['contact_links'][$index] = $this->buildContactLinkRow($link, $index, TRUE);
    }

    // Always add an empty row for new entries
    $new_index = count($contact_links);
    $form['contact_info']['contact_links'][$new_index] = $this->buildContactLinkRow([], $new_index, FALSE);

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    parent::blockValidate($form, $form_state);
    
    // Ensure upload directory is accessible before file upload
    $upload_location = $this->getUploadLocation();
    $file_system = \Drupal::service('file_system');
    
    if (!$file_system->prepareDirectory($upload_location, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS)) {
      $form_state->setErrorByName('logo_section][logo_upload', $this->t('Upload directory could not be created or is not accessible: @dir', ['@dir' => $upload_location]));
    }
  }

  /**
   * Build a single social link row.
   */
  protected function buildSocialLinkRow($link, $index, $is_existing = TRUE) {
    $platforms = $this->getSocialPlatforms();
    $platform_options = [];
    
    // For new rows, add an empty option at the beginning
    if (!$is_existing) {
      $platform_options[''] = $this->t('- Select Platform -');
    }
    
    foreach ($platforms as $key => $platform) {
      $platform_options[$key] = $platform['label'];
    }

    $row = [];
    $row['platform'] = [
      '#type' => 'select',
      '#options' => $platform_options,
      '#default_value' => $link['platform'] ?? ($is_existing ? 'custom' : ''),
    ];

    $row['url'] = [
      '#type' => 'url',
      '#default_value' => $link['url'] ?? '',
      '#size' => 40,
    ];

    $row['icon'] = [
      '#type' => 'textfield',
      '#default_value' => $link['icon'] ?? '',
      '#size' => 20,
    ];

    $row['label'] = [
      '#type' => 'textfield',
      '#default_value' => $link['label'] ?? '',
      '#size' => 15,
    ];

    // For existing rows, show a delete checkbox. For new rows, show nothing.
    if ($is_existing) {
      $row['delete'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Delete this link'),
        '#title_display' => 'invisible',
      ];
    } else {
      $row['delete'] = [
        '#markup' => '<em>' . $this->t('(new)') . '</em>',
      ];
    }

    return $row;
  }

  /**
   * Build a single contact link row.
   */
  protected function buildContactLinkRow($link, $index, $is_existing = TRUE) {
    $contact_types = $this->getContactTypes();
    $type_options = [];
    
    // For new rows, add an empty option at the beginning
    if (!$is_existing) {
      $type_options[''] = $this->t('- Select Type -');
    }
    
    foreach ($contact_types as $key => $type) {
      $type_options[$key] = $type['label'];
    }

    $row = [];
    $row['type'] = [
      '#type' => 'select',
      '#options' => $type_options,
      '#default_value' => $link['type'] ?? ($is_existing ? 'custom' : ''),
    ];

    $row['value'] = [
      '#type' => 'textfield',
      '#default_value' => $link['value'] ?? '',
      '#size' => 40,
    ];

    $row['icon'] = [
      '#type' => 'textfield',
      '#default_value' => $link['icon'] ?? '',
      '#size' => 20,
    ];

    $row['label'] = [
      '#type' => 'textfield',
      '#default_value' => $link['label'] ?? '',
      '#size' => 15,
    ];

    // For existing rows, show a delete checkbox. For new rows, show nothing.
    if ($is_existing) {
      $row['delete'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Delete this contact info'),
        '#title_display' => 'invisible',
      ];
    } else {
      $row['delete'] = [
        '#markup' => '<em>' . $this->t('(new)') . '</em>',
      ];
    }

    return $row;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $values = $form_state->getValues();

    // Handle logo upload with proper error handling
    if (!empty($values['logo_section']['logo_upload'][0])) {
      $file = File::load($values['logo_section']['logo_upload'][0]);
      if ($file) {
        // Remove old file usage if exists
        if (!empty($this->configuration['logo_fid']) && $this->configuration['logo_fid'] != $file->id()) {
          $old_file = File::load($this->configuration['logo_fid']);
          if ($old_file) {
            $file_usage = \Drupal::service('file.usage');
            $file_usage->delete($old_file, 'header_block', 'block', $this->getPluginId());
          }
        }
        
        $file->setPermanent();
        $file->save();
        
        // Track file usage for this block
        $file_usage = \Drupal::service('file.usage');
        $file_usage->add($file, 'header_block', 'block', $this->getPluginId());
        
        $this->configuration['logo_fid'] = $file->id();
      }
    } elseif (empty($values['logo_section']['logo_upload']) && !empty($this->configuration['logo_fid'])) {
      // Handle file removal
      $old_file = File::load($this->configuration['logo_fid']);
      if ($old_file) {
        $file_usage = \Drupal::service('file.usage');
        $file_usage->delete($old_file, 'header_block', 'block', $this->getPluginId());
      }
      $this->configuration['logo_fid'] = '';
    }

    // Safely handle other configuration values
    $this->configuration['site_name'] = $values['logo_section']['site_name'] ?? 'SMST';
    $this->configuration['menu_name'] = $values['menu_section']['menu_name'] ?? 'main';
    $this->configuration['search_enabled'] = !empty($values['menu_section']['search_enabled']);

    // Process social links with delete checkboxes
    $social_links = [];
    $social_data = $values['social_links'] ?? $values['social_media']['social_links'] ?? [];
    if (!empty($social_data)) {
      foreach ($social_data as $index => $link) {
        // Skip if marked for deletion
        if (!empty($link['delete'])) {
          continue;
        }
        
        // Only save if URL is provided (for new entries)
        if (!empty($link['url']) && !empty($link['platform'])) {
          $social_links[] = [
            'platform' => (string) ($link['platform'] ?? ''),
            'url' => (string) ($link['url'] ?? ''),
            'icon' => (string) ($link['icon'] ?? ''),
            'label' => (string) ($link['label'] ?? ''),
          ];
        }
      }
    }
    $this->configuration['social_links'] = $social_links;
    
    // Process contact links with delete checkboxes
    $contact_links = [];
    $contact_data = $values['contact_links'] ?? $values['contact_info']['contact_links'] ?? [];
    if (!empty($contact_data)) {
      foreach ($contact_data as $index => $link) {
        // Skip if marked for deletion
        if (!empty($link['delete'])) {
          continue;
        }
        
        // Only save if value is provided (for new entries)
        if (!empty($link['value']) && !empty($link['type'])) {
          $contact_links[] = [
            'type' => (string) ($link['type'] ?? ''),
            'value' => (string) ($link['value'] ?? ''),
            'icon' => (string) ($link['icon'] ?? ''),
            'label' => (string) ($link['label'] ?? ''),
          ];
        }
      }
    }
    $this->configuration['contact_links'] = $contact_links;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->getConfiguration();

    // Get logo URL with proper error handling
    $logo_url = '';
    $logo_alt = $config['site_name'] ?? 'Logo';
    if (!empty($config['logo_fid'])) {
      $file = File::load($config['logo_fid']);
      if ($file && $file->isPermanent()) {
        try {
          $logo_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        } catch (\Exception $e) {
          \Drupal::logger('header_block')->error('Error generating logo URL: @error', ['@error' => $e->getMessage()]);
        }
      }
    }

    // Get menu tree with error handling
    $menu_name = $config['menu_name'] ?? 'main';
    $menu_build = [];
    
    try {
      $parameters = new MenuTreeParameters();
      $parameters->setMaxDepth(max_depth: 4); // Increase depth to support more nested levels
      $tree = $this->menuTree->load($menu_name, $parameters);
      $manipulators = [
        ['callable' => 'menu.default_tree_manipulators:checkAccess'],
        ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
      ];
      $tree = $this->menuTree->transform($tree, $manipulators);
      $menu_build = $this->menuTree->build($tree);
    } catch (\Exception $e) {
      \Drupal::logger('header_block')->error('Error building menu: @error', ['@error' => $e->getMessage()]);
    }

    // Ensure all values are properly set and not null - cast to strings to prevent Html::escape errors
    $social_links = $config['social_links'] ?? [];
    $contact_links = $config['contact_links'] ?? [];
    $site_name = (string) ($config['site_name'] ?? 'SMST');
    $search_enabled = $config['search_enabled'] ?? TRUE;

    return [
      '#theme' => 'complete_header',
      '#social_links' => $social_links,
      '#contact_links' => $contact_links,
      '#logo_url' => (string) $logo_url,
      '#logo_alt' => (string) $logo_alt,
      '#site_name' => $site_name,
      '#main_menu' => $menu_build,
      '#search_enabled' => $search_enabled,
      '#cache' => [
        'max-age' => 3600,
        'contexts' => ['url.path'],
        'tags' => ['config:system.menu.' . $menu_name],
      ],
    ];
  }

}
