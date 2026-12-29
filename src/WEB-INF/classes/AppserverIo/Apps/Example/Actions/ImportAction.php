<?php

/**
 * AppserverIo\Apps\Example\Actions\ImportAction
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

namespace AppserverIo\Apps\Example\Actions;

use AppserverIo\Lang\Boolean;
use AppserverIo\Routlt\DispatchAction;
use AppserverIo\Routlt\Annotations as RLT;
use AppserverIo\Apps\Example\Utils\RequestKeys;
use AppserverIo\Psr\EnterpriseBeans\Annotations as EPB;
use AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface;
use AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface;

/**
 * Example servlet that imports .csv files by uploading them and sends a message to the
 * message queue to start the import.
 *
 * @author    Tim Wagner <tw@appserver.io>
 * @copyright 2015 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io-apps/example
 * @link      http://www.appserver.io
 *
 * @RLT\Path(
 *     name="/import",
 *     results={
 *         @RLT\Result(name="input", result="/dhtml/import.dhtml", type="ServletDispatcherResult"),
 *         @RLT\Result(name="failure", result="/dhtml/import.dhtml", type="ServletDispatcherResult"),
 *         @RLT\Result(name="importing", result="/index.do/index?notice=importing#content", type="RedirectResult", code=303),
 *         @RLT\Result(name="uploaded", result="/index.do/import?notice=uploaded", type="RedirectResult", code=303),
 *         @RLT\Result(name="deleted", result="/index.do/import?notice=file-deleted", type="RedirectResult", code=303)
 *     }
 * )
 */
class ImportAction extends DispatchAction
{

    /**
     * The ImportProcessor instance to handle the import functionality.
     *
     * @var \AppserverIo\Apps\Example\Services\ImportProcessor
     * @EPB\EnterpriseBean
     */
    protected $importProcessor;

    /**
     * Returns the ImportProcessor instance to handle the import functionality.
     *
     * @return \AppserverIo\RemoteMethodInvocation\RemoteObjectInterface The instance
     */
    public function getImportProcessor()
    {
        return $this->importProcessor;
    }

    /**
     * Default action to invoke if no action parameter has been found in the request.
     *
     * Loads all .csv file uploads and attaches it to the servlet context ready to be rendered
     * by the template.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface  $servletRequest  The request instance
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface $servletResponse The response instance
     *
     * @return string|null The action result
     *
     * @RLT\Action(name="/index")
     */
    public function indexAction(HttpServletRequestInterface $servletRequest, HttpServletResponseInterface $servletResponse)
    {

        // attach a list with all files that can be imported to the request
        $servletRequest->setAttribute(RequestKeys::OVERVIEW_DATA, $this->getImportProcessor()->findAll());
    }

    /**
     * Loads the sample entity with the sample ID found in the request and attaches
     * it to the servlet context ready to be rendered by the template.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface  $servletRequest  The request instance
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface $servletResponse The response instance
     *
     * @return string|null The action result
     *
     * @RLT\Action(name="/import")
     */
    public function importAction(HttpServletRequestInterface $servletRequest, HttpServletResponseInterface $servletResponse)
    {

        // send the file with the name passed as request parameter to the message queue
        if ($this->getImportProcessor()->import((string) $servletRequest->getParameter(RequestKeys::FILENAME, FILTER_UNSAFE_RAW))) {
            return 'importing';
        }

        // if the file is not available, add an error message
        $servletRequest->setAttribute(RequestKeys::ERROR_MESSAGES, array('This file is not on the server any more. Upload it again, then import it.'));
        // attach a list with all files that can be imported to the request
        $servletRequest->setAttribute(RequestKeys::OVERVIEW_DATA, $this->getImportProcessor()->findAll());
    }

    /**
     * Handles a .csv file upload by storing the uploaded file in the directory specified
     * by the php.ini configuration upload_tmp_dir.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface  $servletRequest  The request instance
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface $servletResponse The response instance
     *
     * @return string|null The action result
     *
     * @RLT\Action(name="/upload")
     */
    public function uploadAction(HttpServletRequestInterface $servletRequest, HttpServletResponseInterface $servletResponse)
    {

        // check if a CSV file has been selected
        $fileToUpload = $servletRequest->getPart(RequestKeys::FILE_TO_UPLOAD);
        if ($fileToUpload && strtolower(pathinfo((string) $fileToUpload->getFilename(), PATHINFO_EXTENSION)) === 'csv') {
            // upload the file and watch the directory, if requested
            $watchDirectory = new Boolean((bool) $servletRequest->getParameter(RequestKeys::WATCH_DIRECTORY, FILTER_VALIDATE_BOOLEAN));
            $this->getImportProcessor()->upload($fileToUpload, $watchDirectory);
            return 'uploaded';
        }

        // if no file has been selected, add an error message
        $servletRequest->setAttribute(RequestKeys::ERROR_MESSAGES, array('Choose a file that ends with .csv, then upload it.'));
        // attach a list with all files that can be imported to the request
        $servletRequest->setAttribute(RequestKeys::OVERVIEW_DATA, $this->getImportProcessor()->findAll());
    }

    /**
     * Deletes the uploaded .csv file from the directory specified by the php.ini configuration upload_tmp_dir.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface  $servletRequest  The request instance
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface $servletResponse The response instance
     *
     * @return string|null The action result
     *
     * @RLT\Action(name="/delete")
     */
    public function deleteAction(HttpServletRequestInterface $servletRequest, HttpServletResponseInterface $servletResponse)
    {

        // delete the file from the temporary upload directory
        $this->getImportProcessor()->delete((string) $servletRequest->getParameter(RequestKeys::FILENAME, FILTER_UNSAFE_RAW));
        return 'deleted';
    }
}
