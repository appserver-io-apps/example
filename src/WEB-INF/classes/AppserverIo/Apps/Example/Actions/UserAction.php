<?php

/**
 * AppserverIo\Apps\Example\Actions\UserAction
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

use AppserverIo\Routlt\DispatchAction;
use AppserverIo\Routlt\Annotations as RLT;
use AppserverIo\Apps\Example\Utils\ViewHelper;
use AppserverIo\Apps\Example\Utils\RequestKeys;
use AppserverIo\Psr\EnterpriseBeans\Annotations as EPB;
use AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface;
use AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface;

/**
 * Example action implementation that loads data over a persistence container proxy
 * and renders a list, based on the returned values.
 *
 * Additional it provides functionality to edit, delete und persist the data of the
 * user actually logged into the system.
 *
 * @author    Tim Wagner <tw@appserver.io>
 * @copyright 2015 TechDivision GmbH <info@appserver.io>
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io-apps/example
 * @link      http://www.appserver.io
 *
 * @RLT\Path(
 *     name="/user",
 *     results={
 *         @RLT\Result(name="input", result="/dhtml/user.dhtml", type="ServletDispatcherResult"),
 *         @RLT\Result(name="failure", result="/dhtml/user.dhtml", type="ServletDispatcherResult"),
 *         @RLT\Result(name="saved", result="/index.do/user?notice=profile-saved", type="RedirectResult", code=303)
 *     }
 * )
 */
class UserAction extends DispatchAction
{

    /**
     * The UserProcessor instance to handle the user functionality.
     *
     * @var \AppserverIo\Apps\Example\Services\UserProcessor
     * @EPB\EnterpriseBean
     */
    protected $userProcessor;

    /**
     * Returns the ImportProcessor instance to handle the user functionality.
     *
     * @return \AppserverIo\RemoteMethodInvocation\RemoteObjectInterface The instance
     */
    public function getUserProcessor()
    {
        return $this->userProcessor;
    }

    /**
     * Default action to invoke if no action parameter has been found in the request.
     *
     * Loads the data of the user actually logged into the system and attaches it to the servlet
     * context ready to be rendered by the template.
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

        // load the data of the user actually logged into the system
        $servletRequest->setAttribute(RequestKeys::VIEW_DATA, $this->getUserProcessor()->getUserViewData(ViewHelper::singleton()->getUsername($servletRequest)));
    }

    /**
     * Invoked if the uses has to be saved.
     *
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletRequestInterface  $servletRequest  The request instance
     * @param \AppserverIo\Psr\Servlet\Http\HttpServletResponseInterface $servletResponse The response instance
     *
     * @return string|null The action result
     *
     * @RLT\Action(name="/save")
     */
    public function saveAction(HttpServletRequestInterface $servletRequest, HttpServletResponseInterface $servletResponse)
    {

        // validate the data
        $errors = array();
        if (!$email = $servletRequest->getParameter(RequestKeys::EMAIL, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a complete e-mail address, for example name@example.com.';
        }
        if (!in_array($userLocale = $servletRequest->getParameter(RequestKeys::USER_LOCALE, FILTER_UNSAFE_RAW), ViewHelper::LOCALES, true)) {
            $errors[] = 'Choose one of the languages.';
        }
        $contractedHours = $servletRequest->getParameter(RequestKeys::CONTRACTED_HOURS, FILTER_VALIDATE_INT);
        if (!is_int($contractedHours) || $contractedHours < 0 || $contractedHours > 744) {
            $errors[] = 'Enter the hours per month as a whole number from 0 to 744.';
        }
        $rate = $servletRequest->getParameter(RequestKeys::RATE, FILTER_VALIDATE_INT);
        if (!is_int($rate) || $rate < 0) {
            $errors[] = 'Enter the rate as a whole number.';
        }

        // save the data, if everything is fine
        $username = ViewHelper::singleton()->getUsername($servletRequest);
        if (empty($errors)) {
            $this->getUserProcessor()->update($username, $email, $userLocale, $contractedHours, $rate);
            return 'saved';
        }

        // otherwise show the page with the messages
        $servletRequest->setAttribute(RequestKeys::ERROR_MESSAGES, $errors);
        $servletRequest->setAttribute(RequestKeys::VIEW_DATA, $this->getUserProcessor()->getUserViewData($username));
    }
}
