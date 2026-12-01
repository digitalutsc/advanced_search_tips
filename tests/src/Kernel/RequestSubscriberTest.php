<?php

namespace Drupal\Tests\advanced_search_tips\Kernel;

use Drupal\Core\Routing\RouteMatch;
use Drupal\KernelTests\KernelTestBase;
use Drupal\advanced_search_tips\EventSubscriber\RequestSubscriber;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Route;

/**
 * Tests the search request validation of RequestSubscriber.
 *
 * @group advanced_search_tips
 */
#[RunTestsInSeparateProcesses]
class RequestSubscriberTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'advanced_search_tips'];

  /**
   * The settings belong to advanced_search, which CI doesn't install.
   *
   * @var string[]
   */
  protected static $configSchemaCheckerExclusions = [
    'advanced_search.settings',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->config('advanced_search.settings')
      ->set('search_request_validation', 1)
      ->save();
  }

  /**
   * Runs the subscriber for a request.
   *
   * @param array $query
   *   The query parameters.
   * @param string $route_name
   *   The name of the matched route.
   * @param array $headers
   *   Request headers.
   *
   * @return bool
   *   TRUE if the request is accepted, FALSE if it gets a 400 response.
   */
  protected function accepts(array $query, string $route_name = 'view.advanced_search.page_1', array $headers = []): bool {
    $request = Request::create('/search-results', 'GET', $query);
    foreach ($headers as $name => $value) {
      $request->headers->set($name, $value);
    }
    $event = new RequestEvent($this->container->get('http_kernel'), $request, HttpKernelInterface::MAIN_REQUEST);
    $subscriber = new RequestSubscriber(
      new RouteMatch($route_name, new Route('/search-results')),
      $this->container->get('config.factory'),
    );
    try {
      $subscriber->onRequest($event);
    }
    catch (BadRequestHttpException) {
      return FALSE;
    }
    return TRUE;
  }

  /**
   * The subscriber is registered for the request event.
   */
  public function testRegistered(): void {
    $this->assertInstanceOf(RequestSubscriber::class, $this->container->get('advanced_search.request_subscriber'));
    $listeners = $this->container->get('event_dispatcher')->getListeners('kernel.request');
    $found = FALSE;
    foreach ($listeners as $listener) {
      if (is_array($listener) && $listener[0] instanceof RequestSubscriber) {
        $found = TRUE;
      }
    }
    $this->assertTrue($found);
  }

  /**
   * Well-formed advanced search queries are accepted.
   */
  public function testValidQueries(): void {
    $this->assertTrue($this->accepts([]));
    $this->assertTrue($this->accepts(['search_api_fulltext' => 'maps']));
    $this->assertTrue($this->accepts([
      'a' => [
        ['f' => 'all', 'i' => 'IS', 'v' => 'maps'],
        ['c' => 'AND', 'f' => 'title', 'i' => 'IS', 'v' => 'toronto'],
      ],
    ]));
    $this->assertTrue($this->accepts([
      'f' => ['type:Image', 'year:1990', 'genre:map', 'language:en'],
    ]));
    $this->assertTrue($this->accepts([
      'search_api_fulltext' => 'maps',
      'f' => ['type:Image'],
    ]));
  }

  /**
   * Malformed queries are refused with a 400.
   */
  public function testInvalidQueries(): void {
    // A term without a value.
    $this->assertFalse($this->accepts(['a' => [['f' => 'all']]]));
    // Five facets or more.
    $this->assertFalse($this->accepts(['f' => ['a', 'b', 'c', 'd', 'e']]));
    // Any other array parameter.
    $this->assertFalse($this->accepts(['items_per_page' => ['1', '2']]));
  }

  /**
   * A term that is a string, not an array, is refused (not a fatal error).
   */
  public function testScalarTermRefused(): void {
    $this->assertFalse($this->accepts(['a' => ['maps']]));
    $this->assertFalse($this->accepts([
      'a' => [['f' => 'all', 'v' => 'maps'], 'x'],
    ]));
  }

  /**
   * Requests the validation doesn't apply to are accepted.
   */
  public function testNotValidated(): void {
    $bad = ['a' => [['f' => 'all']]];
    // From a page of the site.
    $this->assertTrue($this->accepts($bad, 'view.advanced_search.page_1', ['referer' => 'http://example.com/']));
    // Ajax.
    $this->assertTrue($this->accepts($bad, 'view.advanced_search.page_1', ['X-Requested-With' => 'XMLHttpRequest']));
    // Other routes and views.
    $this->assertTrue($this->accepts($bad, 'entity.node.canonical'));
    $this->assertTrue($this->accepts($bad, 'view.solr_search_content.page_1'));

    // Validation off (the default).
    $this->config('advanced_search.settings')
      ->set('search_request_validation', 0)
      ->save();
    $this->assertTrue($this->accepts($bad));
    $this->config('advanced_search.settings')->delete();
    $this->assertTrue($this->accepts($bad));
  }

}
