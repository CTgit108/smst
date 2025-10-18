<?php

namespace Drupal\header_block\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\file\Entity\File;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for custom search functionality.
 */
class SearchController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The renderer service.
   *
   * @var \Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * Constructs a new SearchController object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Render\RendererInterface $renderer
   *   The renderer service.
   */
  public function __construct(Connection $database, EntityTypeManagerInterface $entity_type_manager, RendererInterface $renderer) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
    $this->renderer = $renderer;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('entity_type.manager'),
      $container->get('renderer')
    );
  }

  /**
   * Displays the search results page.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request object.
   *
   * @return array
   *   A render array for the search results page.
   */
  public function searchPage(Request $request) {
    $search_query = $request->query->get('keys', '');
    $page = (int) $request->query->get('page', 0);
    $results_per_page = 10;
    
    $start_time = microtime(TRUE);
    
    // Initialize variables
    $search_results = [];
    $total_results = 0;
    
    if (!empty($search_query)) {
      // Perform the search
      $search_data = $this->performSearch($search_query, $page, $results_per_page);
      $search_results = $search_data['results'];
      $total_results = $search_data['total'];
    }
    
    $search_time = round(microtime(TRUE) - $start_time, 3);
    $total_pages = $total_results > 0 ? ceil($total_results / $results_per_page) : 0;
    
    // Prepare suggested searches
    $suggested_searches = [];
    if (empty($search_results) && !empty($search_query)) {
      $suggested_searches = $this->getSuggestedSearches($search_query);
    }
    
    // Render using our custom template
    $build = [
      '#theme' => 'search_results_page',
      '#search_query' => $search_query,
      '#search_results' => $search_results,
      '#total_results' => $total_results,
      '#current_page' => $page,
      '#total_pages' => $total_pages,
      '#results_per_page' => $results_per_page,
      '#search_time' => $search_time,
      '#suggested_searches' => $suggested_searches,
      '#no_results_message' => $this->getNoResultsMessage($search_query),
      '#cache' => [
        'contexts' => ['url.query_args'],
        'max-age' => 3600,
      ],
    ];
    
    return $build;
  }

  /**
   * Performs the actual search.
   *
   * @param string $search_query
   *   The search query string.
   * @param int $page
   *   The current page number.
   * @param int $results_per_page
   *   Number of results per page.
   *
   * @return array
   *   An array containing search results and total count.
   */
  protected function performSearch($search_query, $page = 0, $results_per_page = 10) {
    $results = [];
    $total = 0;
    
    try {
      $node_storage = $this->entityTypeManager->getStorage('node');
      
      // Escape the search query
      $escaped_query = $this->database->escapeLike($search_query);
      
      // Build the query
      $query = $node_storage->getQuery()
        ->condition('status', 1)
        ->accessCheck(TRUE)
        ->sort('created', 'DESC');
      
      // Add search conditions
      $or_group = $query->orConditionGroup()
        ->condition('title', '%' . $escaped_query . '%', 'LIKE');
      
      // Search in body field if it exists
      $or_group->condition('body.value', '%' . $escaped_query . '%', 'LIKE');
      
      $query->condition($or_group);
      
      // Count total results
      $count_query = clone $query;
      $total = $count_query->count()->execute();
      
      // Apply pagination
      $query->range($page * $results_per_page, $results_per_page);
      
      $node_ids = $query->execute();
      
      if (!empty($node_ids)) {
        $nodes = $node_storage->loadMultiple($node_ids);
        
        foreach ($nodes as $node) {
          $results[] = $this->formatSearchResult($node, $search_query);
        }
      }
      
    } catch (\Exception $e) {
      $this->getLogger('header_block')->error('Search error: @message', ['@message' => $e->getMessage()]);
    }
    
    return [
      'results' => $results,
      'total' => $total,
    ];
  }

  /**
   * Formats a search result.
   *
   * @param \Drupal\Core\Entity\EntityInterface $node
   *   The node entity.
   * @param string $search_query
   *   The search query for highlighting.
   *
   * @return array
   *   Formatted search result array.
   */
  protected function formatSearchResult(EntityInterface $node, $search_query) {
    // Ensure we have a node
    if (!$node instanceof NodeInterface) {
      return [];
    }
    
    $result = [
      'title' => $node->label(),
      'url' => $node->toUrl()->toString(),
      'content_type' => $node->bundle(),
      'date' => $node->getCreatedTime(),
      'excerpt' => '',
      'image' => '',
    ];
    
    // Get excerpt from body field
    if ($node->hasField('body') && !$node->get('body')->isEmpty()) {
      $body_field = $node->get('body')->first();
      if ($body_field) {
        $body = $body_field->getValue()['value'] ?? '';
        $excerpt = $this->createExcerpt($body, $search_query);
        $result['excerpt'] = $excerpt;
      }
    }
    
    // Get featured image if available
    if ($node->hasField('field_image') && !$node->get('field_image')->isEmpty()) {
      $image_field_item = $node->get('field_image')->first();
      if ($image_field_item) {
        $image_entity = $image_field_item->getValue()['target_id'] ?? null;
        if ($image_entity) {
          $image_file = File::load($image_entity);
          if ($image_file instanceof File) {
            $result['image'] = \Drupal::service('file_url_generator')->generateAbsoluteString($image_file->getFileUri());
          }
        }
      }
    }
    
    return $result;
  }

  /**
   * Creates an excerpt with highlighted search terms.
   *
   * @param string $text
   *   The full text.
   * @param string $search_query
   *   The search query to highlight.
   * @param int $excerpt_length
   *   Maximum length of excerpt.
   *
   * @return string
   *   The formatted excerpt.
   */
  protected function createExcerpt($text, $search_query, $excerpt_length = 300) {
    // Strip HTML tags
    $text = strip_tags($text);
    
    // Find the position of the search term
    $pos = stripos($text, $search_query);
    
    if ($pos !== FALSE) {
      // Extract text around the search term
      $start = max(0, $pos - 100);
      $excerpt = substr($text, $start, $excerpt_length);
      
      // Highlight the search term
      $excerpt = str_ireplace($search_query, '<mark>' . $search_query . '</mark>', $excerpt);
      
      // Add ellipsis if text was truncated
      if ($start > 0) {
        $excerpt = '...' . $excerpt;
      }
      if (strlen($text) > $start + $excerpt_length) {
        $excerpt .= '...';
      }
    } else {
      // Just take the beginning of the text
      $excerpt = substr($text, 0, $excerpt_length);
      if (strlen($text) > $excerpt_length) {
        $excerpt .= '...';
      }
    }
    
    return $excerpt;
  }

  /**
   * Gets suggested searches when no results are found.
   *
   * @param string $search_query
   *   The original search query.
   *
   * @return array
   *   Array of suggested search terms.
   */
  protected function getSuggestedSearches($search_query) {
    // Return some common search suggestions
    return [
      'faculty',
      'admissions',
      'research',
      'programs',
      'events',
      'news',
    ];
  }

  /**
   * Gets the no results message.
   *
   * @param string $search_query
   *   The search query.
   *
   * @return string
   *   The no results message.
   */
  protected function getNoResultsMessage($search_query) {
    if (empty($search_query)) {
      return '<p>Please enter a search term to find content.</p>';
    }
    
    return '<p>We couldn\'t find any content matching your search. Try using different keywords or browse our popular sections below.</p>';
  }

}