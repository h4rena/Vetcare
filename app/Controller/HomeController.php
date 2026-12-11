<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    /** @var Engine */
    private $app;
    /** @var Session */
    private $session;

    /**
     * @param Engine $app
     * @param Session $session
     */
    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function index(): void
    {
        $user = $this->session->get('user');
        if (is_array($user) && ($user['role'] ?? null) === 'admin') {
            $this->app->redirect('/dashboard');
            return;
        }

        $this->app->render('index', ['flash' => $this->pullFlash()]);
    }

    /**
     * @return array{type:string,message:string,link?:string,link_label?:string}|null
     */
    private function pullFlash(): ?array
    {
        $flash = $this->session->get('flash');
        $this->session->delete('flash');

        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        $result = [
            'type' => (string) $flash['type'],
            'message' => (string) $flash['message'],
        ];
        if (isset($flash['link']) && is_string($flash['link'])) {
            $result['link'] = $flash['link'];
        }
        if (isset($flash['link_label']) && is_string($flash['link_label'])) {
            $result['link_label'] = $flash['link_label'];
        }

        return $result;
    }
}
