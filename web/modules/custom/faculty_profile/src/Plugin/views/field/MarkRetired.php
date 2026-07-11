<?php

namespace Drupal\faculty_profile\Plugin\views\field;

use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Drupal\Core\Url;
use Drupal\Core\Link;

/**
 * Provides a "Mark as Retired" button.
 *
 * @ViewsField("mark_retired")
 */
class MarkRetired extends FieldPluginBase {

    /**
     * {@inheritdoc}
     */
    public function query() {
        // No database query required.
    }

    /**
     * {@inheritdoc}
     */
    public function render(ResultRow $values) {

        // Current logged-in user.
        $current_user = \Drupal::currentUser();

        // Only Administrator can see this button.
        if (!$current_user->hasRole('administrator')) {
            return '';
        }


        // Load current node.
        $node = $values->_entity;

        if (!$node) {
            return '';
        }

        // Only for Faculty content type.
        if ($node->bundle() !== 'faculty') {
            return '';
        }

        // Hide button if already retired.
        if ($node->get('field_faculty_status')->value === 'retired') {
            return '';
        }

        // Create route URL.
        $url = Url::fromRoute('faculty_profile.retire', [
            'node' => $node->id(),
        ]);

        // Add destination to return back to current page.
        $url->setOption('query', [
            'destination' => \Drupal::service('path.current')->getPath(),
        ]);

        // Return link.
        return Link::fromTextAndUrl(
            $this->t('Mark as Retired'),
            $url
        )->toString();
    }
}
