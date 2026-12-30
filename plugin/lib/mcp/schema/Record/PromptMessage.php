<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PromptMessage extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'PromptMessage';

    /**
     * @return \Pressylo\Library\McpSchema\Contract\ContentBlock
     */
    public function getContent(): \Pressylo\Library\McpSchema\Contract\ContentBlock
    {
        /** @var \Pressylo\Library\McpSchema\Contract\ContentBlock $value */
        $value = $this->declaredValue('content');

        return $value;
    }

    /**
     * @return 'assistant'|'user'
     */
    public function getRole(): string
    {
        /** @var 'assistant'|'user' $value */
        $value = $this->declaredValue('role');

        return $value;
    }
}
