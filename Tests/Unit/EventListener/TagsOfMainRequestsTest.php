<?php

/*
 * This file is part of the FOSHttpCacheBundle package.
 *
 * (c) FriendsOfSymfony <http://friendsofsymfony.github.com/>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FOS\HttpCacheBundle\Tests\Unit\EventListener;

use FOS\HttpCacheBundle\CacheManager;
use FOS\HttpCacheBundle\EventListener\TagSubscriber;
use FOS\HttpCacheBundle\Handler\TagHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\FilterResponseEvent;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Several main requests in one process, with one tag handler.
 */
class TagsOfMainRequestsTest extends TestCase
{
    private $cacheManager;

    private $tagHandler;

    private $dispatcher;

    private $kernel;

    /**
     * @before
     */
    public function createSubscriber()
    {
        $this->cacheManager = $this->getMockBuilder('FOS\HttpCacheBundle\CacheManager')->disableOriginalConstructor()->getMock();
        $this->cacheManager->method('supports')->will($this->returnValue(true));

        $this->tagHandler = new TagHandler($this->cacheManager);
        $this->dispatcher = new EventDispatcher();
        $this->dispatcher->addSubscriber(new TagSubscriber($this->tagHandler));
        $this->kernel = $this->getMockBuilder('Symfony\Component\HttpKernel\HttpKernelInterface')->getMock();
    }

    public function testEachMainRequestHasItsOwnTags()
    {
        $this->start(HttpKernelInterface::MASTER_REQUEST);
        $this->tagHandler->addTags(array('first'));
        $this->assertTags(array('first'), $this->finish(HttpKernelInterface::MASTER_REQUEST));

        $this->start(HttpKernelInterface::MASTER_REQUEST);
        $this->tagHandler->addTags(array('second'));
        $this->assertTags(array('second'), $this->finish(HttpKernelInterface::MASTER_REQUEST));
    }

    public function testRequestWithoutResponseLeavesNoTags()
    {
        $this->start(HttpKernelInterface::MASTER_REQUEST);
        $this->tagHandler->addTags(array('failed'));

        $this->start(HttpKernelInterface::MASTER_REQUEST);
        $this->tagHandler->addTags(array('next'));
        $this->assertTags(array('next'), $this->finish(HttpKernelInterface::MASTER_REQUEST));
    }

    public function testTagsOfSubRequestsAreKept()
    {
        $this->start(HttpKernelInterface::MASTER_REQUEST);
        $this->tagHandler->addTags(array('page'));
        $this->start(HttpKernelInterface::SUB_REQUEST);
        $this->tagHandler->addTags(array('block'));
        $this->finish(HttpKernelInterface::SUB_REQUEST);

        $this->assertTags(array('page', 'block'), $this->finish(HttpKernelInterface::MASTER_REQUEST));
    }

    public function testResponseCanBeTaggedAgain()
    {
        $this->start(HttpKernelInterface::MASTER_REQUEST);
        $this->tagHandler->addTags(array('page'));
        $response = $this->finish(HttpKernelInterface::MASTER_REQUEST);

        $this->tagHandler->addTags(array('late'));
        $this->tagHandler->tagResponse($response);
        $this->assertTags(array('page', 'late'), $response);
    }

    public function testTagsOfTheConstructorAreOnEveryResponse()
    {
        $this->tagHandler = new TagHandlerWithCommonTag($this->cacheManager);
        $this->dispatcher = new EventDispatcher();
        $this->dispatcher->addSubscriber(new TagSubscriber($this->tagHandler));

        foreach (array('first', 'second', 'third') as $tag) {
            $this->start(HttpKernelInterface::MASTER_REQUEST);
            $this->tagHandler->addTags(array($tag));
            $this->assertTags(array('common', $tag), $this->finish(HttpKernelInterface::MASTER_REQUEST));
        }
    }

    private function start($type)
    {
        $this->dispatcher->dispatch(KernelEvents::REQUEST, new GetResponseEvent($this->kernel, new Request(), $type));
    }

    private function finish($type)
    {
        $response = new Response();
        $this->dispatcher->dispatch(KernelEvents::RESPONSE, new FilterResponseEvent($this->kernel, new Request(), $type, $response));

        return $response;
    }

    private function assertTags(array $tags, Response $response)
    {
        $this->assertSame(implode(',', $tags), $response->headers->get('X-Cache-Tags'));
    }
}

class TagHandlerWithCommonTag extends TagHandler
{
    public function __construct(CacheManager $cacheManager)
    {
        parent::__construct($cacheManager);
        $this->addTags(array('common'));
    }
}
