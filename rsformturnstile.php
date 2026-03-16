<?php
/**
 * @package RSForm! Pro Cloudflare Turnstile
 * @copyright (C) 2026
 * @license GPL2
 */

// no direct access
defined('_JEXEC') or die('Restricted access');

class plgSystemRsformturnstile extends JPlugin
{
    /**
     * RSForm! Pro validation event
     * 
     * @param array $args Array containing 'invalid', 'formId', and 'post'
     */
    public function rsfp_f_onBeforeFormValidation(&$args)
    {
        $app = JFactory::getApplication();
        $post = $args['post'];
        $formId = $args['formId'];

        // The token sent by Cloudflare Turnstile
        $token = $app->input->get('cf-turnstile-response', '', 'string');

        if (empty($token)) {
            // Registration/Validation failed
            $args['invalid'][] = 'turnstile';
            return;
        }

        $secretKey = $this->params->get('secret_key');
        if (empty($secretKey)) {
            return;
        }

        $verifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

        try {
            $http = JHttpFactory::getHttp();
            $response = $http->post($verifyUrl, array(
                'secret' => $secretKey,
                'response' => $token,
                'remoteip' => $app->input->server->get('REMOTE_ADDR')
            ));

            if ($response->code == 200) {
                $body = json_decode($response->body);
                if (!$body || !$body->success) {
                    $args['invalid'][] = 'turnstile';
                }
            } else {
                // If API is down, we might want to allow submission or fail gracefully
                // For security, we fail
                $args['invalid'][] = 'turnstile';
            }
        } catch (Exception $e) {
            $args['invalid'][] = 'turnstile';
        }
    }

    /**
     * Inject Turnstile script on the frontend
     */
    public function onAfterRoute()
    {
        $app = JFactory::getApplication();
        if ($app->isClient('administrator')) {
            return;
        }

        $doc = JFactory::getDocument();
        if ($doc->getType() == 'html') {
            $doc->addScript('https://challenges.cloudflare.com/turnstile/v0/api.js');
        }
    }

    /**
     * Inject the Turnstile widget into the form layout
     * 
     * @param array $args Array containing form layout
     */
    public function rsfp_f_onBeforeFormDisplay(&$args)
    {
        $siteKey = $this->params->get('site_key');
        if (empty($siteKey)) {
            return;
        }

        $theme = $this->params->get('theme', 'auto');
        $widget = '<div class="cf-turnstile" data-sitekey="' . $siteKey . '" data-theme="' . $theme . '"></div>';

        $layoutKey = null;
        if (is_array($args)) {
            if (isset($args['formLayout'])) {
                $layoutKey = 'formLayout';
            } elseif (isset($args['FormLayout'])) {
                $layoutKey = 'FormLayout';
            }

            if ($layoutKey) {
                if (strpos($args[$layoutKey], '{turnstile}') !== false) {
                    $args[$layoutKey] = str_replace('{turnstile}', $widget, $args[$layoutKey]);
                } else {
                    if (strpos($args[$layoutKey], 'cf-turnstile') === false) {
                        $args[$layoutKey] .= $widget;
                    }
                }
            }
        } elseif (is_object($args)) {
            if (isset($args->formLayout)) {
                $layoutKey = 'formLayout';
            } elseif (isset($args->FormLayout)) {
                $layoutKey = 'FormLayout';
            }

            if ($layoutKey) {
                if (strpos($args->$layoutKey, '{turnstile}') !== false) {
                    $args->$layoutKey = str_replace('{turnstile}', $widget, $args->$layoutKey);
                } else {
                    if (strpos($args->$layoutKey, 'cf-turnstile') === false) {
                        $args->$layoutKey .= $widget;
                    }
                }
            }
        }
    }
}
