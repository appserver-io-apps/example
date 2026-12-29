<?php

/**
 * AppserverIo\Apps\Example\MessageBeans\ImportReceiver
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is available through the world-wide-web at this URL:
 * http://opensource.org/licenses/osl-3.0.php
 *
 * PHP version 5
 *
 * @author    Tim Wagner <tw@appserver.io>
 * @copyright 2015 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io-apps/example
 * @link      http://www.appserver.io
 */

namespace AppserverIo\Apps\Example\MessageBeans;

use AppserverIo\Psr\Pms\MessageInterface;
use AppserverIo\Messaging\ArrayMessage;
use AppserverIo\Messaging\Utils\PriorityMedium;
use AppserverIo\Messaging\AbstractMessageListener;
use AppserverIo\Psr\EnterpriseBeans\Annotations as EPB;

/**
 * This is the implementation of a import message receiver.
 *
 * @author    Tim Wagner <tw@appserver.io>
 * @copyright 2015 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io-apps/example
 * @link      http://www.appserver.io
 *
 * @EPB\MessageDriven
 */
class ImportReceiver extends AbstractMessageListener
{

    /**
     * The queue sender for sending the import message.
     *
     * @var \AppserverIo\Messaging\QueueSender
     * @EPB\Resource(name="importChunk", type="pms/importChunk")
     */
    protected $importChunkSender;

    /**
     * Returns the queue sender for sending the import message.
     *
     * @return @var AppserverIo\Messaging\QueueSender The queue sender
     */
    protected function getImportChunkSender()
    {
        return $this->importChunkSender;
    }

    /**
     * Will be invoked when a new message for this message bean will be available.
     *
     * @param \AppserverIo\Psr\Pms\MessageInterface $message   A message this message bean is listen for
     * @param string                                $sessionId The session ID
     *
     * @return void
     * @see \AppserverIo\Psr\Pms\MessageListenerInterface::onMessage()
     */
    public function onMessage(MessageInterface $message, $sessionId)
    {

        // log a message that the message has successfully been received
        \info('Successfully received / finished message');

        // define the import file from message
        $importFile = $message->getMessage();

        // the file may have been deleted in the meantime
        if (!is_file($importFile)) {
            \info(sprintf('Can\'t find file %s to import', $importFile));
            $this->updateMonitor($message);
            return;
        }

        // send the lines in chunks, that can be processed in parallel
        foreach (array_chunk(file($importFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), 100) as $chunkData) {
            $chunk = new ArrayMessage($chunkData);
            $chunk->setPriority(PriorityMedium::get());
            $this->getImportChunkSender()->send($chunk, false);

            // reduce CPU load a bit
            usleep(10000); // === 0.01 s
        }

        // update the message monitor for this message
        $this->updateMonitor($message);
    }
}
