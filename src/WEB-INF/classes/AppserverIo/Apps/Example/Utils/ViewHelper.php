<?php

/**
 * AppserverIo\Apps\Example\Utils\ViewHelper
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

namespace AppserverIo\Apps\Example\Utils;

use AppserverIo\Psr\Security\Utils\Constants;
use AppserverIo\Psr\Security\PrincipalInterface;
use AppserverIo\Apps\Example\Entities\Impl\Sample;
use AppserverIo\Apps\Example\Entities\Impl\Product;
use AppserverIo\Apps\Example\Entities\Impl\CartItem;
use AppserverIo\Apps\Example\Exceptions\LoginException;
use AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface;

/**
 * Context keys that are used to store data in a application context.
 *
 * @author    Tim Wagner <tw@appserver.io>
 * @copyright 2015 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io-apps/example
 * @link      http://www.appserver.io
 */
class ViewHelper
{

    /**
     * The applications base URL.
     *
     * @var string
     */
    const BASE_URL = '/';

    /**
     * The languages a user can choose.
     *
     * @var array
     */
    const LOCALES = array('English' => 'en_US', 'German' => 'de_DE');

    /**
     * The messages that can be shown after a redirect.
     *
     * @var array
     */
    const NOTICES = array(
        'saved' => 'Name saved.',
        'deleted' => 'Name deleted.',
        'deleted-all' => 'All names deleted.',
        'importing' => 'The import is running in the background. The names appear here as they are stored.',
        'uploaded' => 'File uploaded. Import it to store its names.',
        'file-deleted' => 'File deleted.',
        'added' => 'Added to your cart.',
        'removed' => 'Removed from your cart.',
        'profile-saved' => 'Profile saved.',
        'signed-out' => 'You are signed out.'
    );

    /**
     * The colours of the products, the key is the product number.
     *
     * @var array
     */
    const COLOURS = array(
        1 => '#2fb8c6', 2 => '#f5b916', 3 => '#c22a5b', 4 => '#5d8a4a', 5 => '#b8693a',
        6 => '#9a7fc4', 7 => '#6fa8dc', 8 => '#5b7079', 9 => '#ee7a66', 10 => '#d9cfb8'
    );

    /**
     * The singleton view helper instance.
     *
     * @var \AppserverIo\Apps\Example\Utils\ViewHelper
     */
    private static $instance;

    /**
     * Private to constructor to avoid instancing this class.
     */
    private function __construct()
    {
    }

    /**
     * Singleton implementation to create a new instance.
     *
     * @return \AppserverIo\Apps\Example\Utils\ViewHelper The singleton instance
     */
    public static function singleton()
    {

        // query whether we've an instance or not
        if (ViewHelper::$instance == null) {
            // create the instance
            ViewHelper::$instance = new ViewHelper();
        }

        // return the instance
        return ViewHelper::$instance;
    }

    /**
     * Load the login errors from the session.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface $servletRequest The request instance
     *
     * @return \AppserverIo\Collections\CollectionInterface|null The collection with the error messages
     */
    public function getLoginErrors(HttpServletRequestInterface $servletRequest)
    {

        // query whether or not we've a session instance
        if ($session = $servletRequest->getSession()) {
            if ($session->hasKey(Constants::FORM_ERRORS)) {
                $loginErrors = $session->getData(Constants::FORM_ERRORS);
                $session->removeData(Constants::FORM_ERRORS);
                return $loginErrors;
            }
        }
    }

    /**
     * Returns base URL for the html base tag.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface $servletRequest The request instance
     *
     * @return string The base URL
     */
    public function getBaseUrl(HttpServletRequestInterface $servletRequest)
    {
        return $servletRequest->getBaseModifier() . ViewHelper::BASE_URL;
    }

    /**
     * Creates and returns the URL to open the dialog to edit the passed entity.
     *
     * @param \AppserverIo\Apps\Example\Entities\Impl\Sample $entity The entity to create the edit link for
     *
     * @return string The URL to open the edit dialog
     */
    public function getEditLink(Sample $entity)
    {
        return sprintf('index.do/index/load?%s=%d#content', RequestKeys::SAMPLE_ID, $entity->getSampleId());
    }

    /**
     * Creates and returns the URL that has to be invoked to delete the passed entity.
     *
     * @param \AppserverIo\Apps\Example\Entities\Impl\Sample $entity The entity to create the deletion link for
     *
     * @return string The URL with the deletion link
     */
    public function getDeleteLink(Sample $entity)
    {
        return sprintf('index.do/index/delete?%s=%d', RequestKeys::SAMPLE_ID, $entity->getSampleId());
    }

    /**
     * Returns TRUE if the web socket server is available, else FALSE.
     *
     * @return boolean TRUE if the web socket server is available
     */
    public function isWebSocketEnabled()
    {
        return is_resource(@fsockopen('127.0.0.1', 8589));
    }

    /**
     * Returns the link to logout the actual user.
     *
     * @return string The link to logout the user actually logged in
     */
    public function getLogoutLink()
    {
        return 'index.do/logout';
    }

    /**
     * Returns the link to edit the data of the actual user.
     *
     * @return string The link to edit the data of the user actually logged in
     */
    public function getUserEditLink()
    {
        return 'index.do/user/index';
    }

    /**
     * Creates and returns the URL that has to be invoked to add the passed entity to the cart.
     *
     * @param \AppserverIo\Apps\Example\Entities\Impl\Product $entity The entity to create the add to cart link for
     *
     * @return string The URL with the add to cart link
     */
    public function getAddToCartLink(Product $entity)
    {
        return sprintf('index.do/cart/addToCart/%d', $entity->getId());
    }

    /**
     * Creates and returns the URL that has to be invoked to delete the passed entity from the cart.
     *
     * @param \AppserverIo\Apps\Example\Entities\Impl\CartItem $entity The entity to create the deletion link for
     *
     * @return string The URL with the deletion link
     */
    public function getDeleteCartItemLink(CartItem $entity)
    {
        return sprintf('index.do/cart/delete/%d', $entity->getProductId());
    }

    /**
     * Returns the session with the passed session name.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface $servletRequest The request instance
     * @param boolean                                                   $create         TRUE if a session has to be created if we can't find any
     *
     * @return \AppserverIo\Psr\Servlet\Http\HttpSessionInterface|null The requested session instance
     */
    public function getLoginSession(HttpServletRequestInterface $servletRequest, $create = false)
    {
        return $servletRequest->getSession($create);
    }

    /**
     * Returns TRUE if a user has been logged in, else FALSE.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface $servletRequest The request instance
     *
     * @return boolean TRUE if a user has been logged into the sytem
     */
    public function isLoggedIn(HttpServletRequestInterface $servletRequest)
    {
        return $servletRequest->getUserPrincipal() instanceof PrincipalInterface;
    }

    /**
     * Returns the name of the user currently logged into the system.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface $servletRequest The request instance
     *
     * @return string Name of the user logged into the system
     * @throws \AppserverIo\Apps\Example\Exceptions\LoginException Is thrown if we can't find a session or a user logged in
     */
    public function getUsername(HttpServletRequestInterface $servletRequest)
    {

        // try to load the user principal
        $userPrincipal = $servletRequest->getUserPrincipal();

        // if we can't find a session, something went wrong
        if ($userPrincipal == null) {
            throw new LoginException('Session has no user registered');
        }

        // return the name of the registered user
        return $userPrincipal->getUsername()->stringValue();
    }

    /**
     * Creates and returns the URL to start the .csv import action.
     *
     * @param string $importFile The file info of the .csv file to import
     *
     * @return string The URL to start the file import
     */
    public function getImportLink($importFile)
    {
        return sprintf('index.do/import/import?%s=%s', RequestKeys::FILENAME, urlencode($importFile));
    }

    /**
     * Creates and returns the URL to delete the uploaded .csv file.
     *
     * @param string $importFile The file info of the .csv file to delete
     *
     * @return string The URL with the deletion link
     */
    public function getDeleteImportFileLink($importFile)
    {
        return sprintf('index.do/import/delete?%s=%s', RequestKeys::FILENAME, urlencode($importFile));
    }

    /**
     * Escapes the passed value for the output in HTML.
     *
     * @param mixed $value The value to escape
     *
     * @return string The escaped value
     */
    public function escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES);
    }

    /**
     * Returns the message to be shown after a redirect.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface $servletRequest The request instance
     *
     * @return string|null The message, if there is one
     */
    public function getNotice(HttpServletRequestInterface $servletRequest)
    {
        return ViewHelper::NOTICES[(string) $servletRequest->getParameter(RequestKeys::NOTICE, FILTER_UNSAFE_RAW)] ?? null;
    }

    /**
     * Returns the colour of the passed product.
     *
     * @param \AppserverIo\Apps\Example\Entities\Impl\Product $product The product
     *
     * @return string The colour
     */
    public function getColour(Product $product)
    {
        return ViewHelper::COLOURS[(int) $product->getProductNumber()] ?? ViewHelper::COLOURS[1];
    }

    /**
     * Describes the process and the thread that handle the actual request.
     *
     * The number of the thread and the number of all threads are only available on Linux.
     *
     * @return array The array with the keys process, thread and threads
     */
    public function getThreadInfo()
    {
        $thread = is_link('/proc/thread-self') ? basename(readlink('/proc/thread-self')) : null;
        return array(
            'process' => getmypid(),
            'thread' => $thread,
            'threads' => $thread ? count(scandir('/proc/self/task')) - 2 : null
        );
    }
}
