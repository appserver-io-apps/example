<?php

/**
 * AppserverIo\Apps\Example\Servlets\ThreadsServlet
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

namespace AppserverIo\Apps\Example\Servlets;

use AppserverIo\Apps\Example\Utils\WaitingThread;
use AppserverIo\Psr\Servlet\Http\HttpServlet;
use AppserverIo\Psr\Servlet\Annotations as SRV;
use AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface;
use AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface;

/**
 * Starts 64 threads within one request and returns when each of them has worked, as JSON.
 *
 * @author    Johann Zelger <jz@appserver.io>
 * @copyright 2026 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io-apps/example
 * @link      http://www.appserver.io
 *
 * @SRV\Route(
 *     name="threads",
 *     displayName="64 threads in one request",
 *     description="Starts 64 threads within one request.",
 *     urlPattern={"/threads.do", "/threads.do*"}
 * )
 */
class ThreadsServlet extends HttpServlet
{

    /**
     * The number of threads to start.
     *
     * @var integer
     */
    const THREADS = 64;

    /**
     * Handles a HTTP POST request.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface  $servletRequest  The request instance
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface $servletResponse The response instance
     *
     * @return void
     */
    public function doPost(HttpServletRequestInterface $servletRequest, HttpServletResponseInterface $servletResponse)
    {

        // start the threads
        $start = microtime(true);
        $threads = array();
        for ($i = 0; $i < ThreadsServlet::THREADS; $i++) {
            $threads[$i] = new WaitingThread(random_int(200, 1200));
            $threads[$i]->start();
        }

        // wait until all of them have finished
        $times = array();
        foreach ($threads as $thread) {
            $thread->join();
            $times[] = array('from' => round(($thread->from - $start) * 1000), 'to' => round(($thread->to - $start) * 1000));
        }

        // all times are milliseconds since the start of the first thread
        $servletResponse->addHeader('Content-Type', 'application/json');
        $servletResponse->appendBodyStream(
            json_encode(array('process' => getmypid(), 'total' => round((microtime(true) - $start) * 1000), 'threads' => $times))
        );
    }
}
