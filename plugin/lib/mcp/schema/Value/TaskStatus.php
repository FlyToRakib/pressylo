<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Value;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TaskStatus
{
    public const CANCELLED = 'cancelled';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    public const INPUT_REQUIRED = 'input_required';
    public const WORKING = 'working';

    private function __construct()
    {
    }
}
