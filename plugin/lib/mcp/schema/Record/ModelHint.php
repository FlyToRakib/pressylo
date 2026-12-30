<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ModelHint extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'ModelHint';

    /**
     * @return null|string
     */
    public function getName(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('name');

        return $value;
    }
}
