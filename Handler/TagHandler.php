<?php

/*
 * This file is part of the FOSHttpCacheBundle package.
 *
 * (c) FriendsOfSymfony <http://friendsofsymfony.github.com/>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FOS\HttpCacheBundle\Handler;

use FOS\HttpCache\Handler\TagHandler as BaseTagHandler;
use Symfony\Component\HttpFoundation\Response;

class TagHandler extends BaseTagHandler
{
    /**
     * @var array
     */
    private $tags = array();

    /**
     * Tags of every response, for example added in the constructor of a child class.
     *
     * @var array|null
     */
    private $commonTags;

    /**
     * {@inheritdoc}
     */
    public function addTags(array $tags)
    {
        $this->tags = array_merge($this->tags, $tags);

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function hasTags()
    {
        return 0 < count($this->tags);
    }

    /**
     * {@inheritdoc}
     */
    public function getTagsHeaderValue()
    {
        return implode(',', array_unique($this->escapeTags($this->tags)));
    }

    /**
     * Forget the tags of the request before.
     *
     * TagSubscriber calls this at the start of each main request. Tags that were added before the first call
     * belong to every response and are kept.
     *
     * @return $this
     */
    public function clearTags()
    {
        if (null === $this->commonTags) {
            $this->commonTags = $this->tags;
        }
        $this->tags = $this->commonTags;

        return $this;
    }

    /**
     * Tag response with the previously added tags.
     *
     * @param Response $response
     * @param bool     $replace  Whether to replace the current tags on the
     *                           response. If false, parses the header to merge
     *                           tags
     *
     * @return $this
     */
    public function tagResponse(Response $response, $replace = false)
    {
        if (!$replace && $response->headers->has($this->getTagsHeaderName())) {
            $header = $response->headers->get($this->getTagsHeaderName());
            if ('' !== $header) {
                $this->addTags(explode(',', $response->headers->get($this->getTagsHeaderName())));
            }
        }

        if ($this->hasTags()) {
            $response->headers->set($this->getTagsHeaderName(), $this->getTagsHeaderValue());
        }

        return $this;
    }
}
