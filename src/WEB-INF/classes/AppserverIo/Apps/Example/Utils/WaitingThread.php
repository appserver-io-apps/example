<?php

/**
 * AppserverIo\Apps\Example\Utils\WaitingThread
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is available through the world-wide-web at this URL:
 * http://opensource.org/licenses/osl-3.0.php
 *
 * PHP version 8
 *
 * @author    Johann Zelger <jz@appserver.io>
 * @copyright 2026 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io-apps/example
 * @link      http://www.appserver.io
 */

namespace AppserverIo\Apps\Example\Utils;

/**
 * A thread that waits, the way it would for the answer of another service, and remembers when it has worked.
 *
 * @author    Johann Zelger <jz@appserver.io>
 * @copyright 2026 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io-apps/example
 * @link      http://www.appserver.io
 */
class WaitingThread extends \Thread
{

    /**
     * The time to wait in milliseconds.
     *
     * @var integer
     */
    public $duration;

    /**
     * The time the thread has started to work, in seconds.
     *
     * @var float
     */
    public $from;

    /**
     * The time the thread has finished its work, in seconds.
     *
     * @var float
     */
    public $to;

    /**
     * Initializes the thread.
     *
     * @param integer $duration The time to wait in milliseconds
     */
    public function __construct($duration)
    {
        $this->duration = $duration;
    }

    /**
     * Runs in the new thread.
     *
     * @return void
     */
    public function run()
    {
        $this->from = microtime(true);
        usleep($this->duration * 1000);
        $this->to = microtime(true);
    }
}
