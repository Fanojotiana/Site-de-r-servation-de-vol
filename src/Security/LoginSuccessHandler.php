<?php

// src/Security/LoginSuccessHandler.php
namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    private RouterInterface $router;

    public function __construct(RouterInterface $router)
    {
        $this->router = $router;
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): RedirectResponse
    {
        $roles = $token->getUser()->getRoles();

        if (in_array('ROLE_ADMIN', $roles, true)) {
            return new RedirectResponse($this->router->generate('admin'));
        }

        if (in_array('ROLE_AGENT', $roles, true)) {
            return new RedirectResponse($this->router->generate('agent_dashboard'));
        }

        if (in_array('ROLE_PASSAGER', $roles, true)) {
            return new RedirectResponse($this->router->generate('app_home'));
        }

        // Fallback : vers accueil
        return new RedirectResponse($this->router->generate('app_home'));
    }
}
