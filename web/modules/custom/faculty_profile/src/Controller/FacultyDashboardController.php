<?php

namespace Drupal\faculty_profile\Controller;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Session\AccountInterface;
use Drupal\user\Entity\User;

/**
 * Controller for faculty dashboard.
 */
class FacultyDashboardController extends ControllerBase {

  /**
   * Displays the faculty dashboard.
   */
  public function dashboard() {
    $current_user_id = $this->currentUser()->id();
    $current_user = User::load($current_user_id);
    
    // Find the faculty node associated with this user
    $query = \Drupal::entityQuery('node')
      ->accessCheck(TRUE)
      ->condition('type', 'faculty')
      ->condition('field_user', $current_user_id);
    
    $nids = $query->execute();
    
    $build = [];
    
    if (empty($nids)) {
      // No faculty profile exists, show create form
      $build['message'] = [
        '#markup' => '<div class="alert alert-info">' . 
          $this->t('You don\'t have a faculty profile yet. <a href="@url" class="btn btn-primary">Create your profile</a>.', 
          ['@url' => '/node/add/faculty']) . '</div>',
      ];
    } else {
      // Show existing profile with edit link
      $nid = reset($nids);
      $node = \Drupal::entityTypeManager()->getStorage('node')->load($nid);
      
      $build['profile_header'] = [
        '#markup' => '<h2>' . $this->t('Your Faculty Profile') . '</h2>',
      ];
      
      // Display the faculty node in full view mode
      $view_builder = \Drupal::entityTypeManager()->getViewBuilder('node');
      $build['profile_view'] = $view_builder->view($node, 'full');
      
      $build['actions'] = [
        '#markup' => '<div class="faculty-profile-actions">' .
          '<a href="' . $node->toUrl('edit-form')->toString() . '" class="btn btn-primary">' . 
          $this->t('Edit Profile') . '</a>' .
          '</div>',
      ];
    }
    
    // Add custom CSS
    $build['#attached']['library'][] = 'faculty_profile/dashboard';
    
    return $build;
  }

  /**
   * Checks access for faculty dashboard.
   */
  public function access(AccountInterface $account) {
    $user = User::load($account->id());
    return AccessResult::allowedIf($user && $user->hasRole('faculty'));
  }

  /**
   * Gets the page title.
   */
  public function getTitle() {
    return $this->t('Faculty Dashboard');
  }
}
