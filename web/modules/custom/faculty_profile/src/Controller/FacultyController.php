<?php

namespace Drupal\faculty_profile\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class FacultyController extends ControllerBase {

  /**
   * Mark faculty as retired.
   */
  public function retire(NodeInterface $node) {

    // Check faculty content type.
    if ($node->bundle() !== 'faculty') {
      throw new AccessDeniedHttpException();
    }

    // Already retired.
    if ($node->get('field_faculty_status')->value === 'retired') {
      $this->messenger()->addWarning(
        $this->t('Faculty is already retired.')
      );
    }
    else {
      // Update status.
      $node->set('field_faculty_status', 'retired');
      $node->save();

      $this->messenger()->addStatus(
        $this->t('Faculty status has been updated to Retired successfully.')
      );
    }

    // Redirect back to previous page.
    $referer = \Drupal::request()->headers->get('referer');

    if (!empty($referer)) {
      return new RedirectResponse($referer);
    }

    // Fallback.
    return $this->redirect('<front>');
  }
}
