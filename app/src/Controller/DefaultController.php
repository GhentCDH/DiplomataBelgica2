<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class DefaultController extends AbstractController
{
    /**
     * The site opens in French: the charter summaries are only available in French. The default locale stays
     * English, the source language of the Twig translations.
     */
    #[Route(path: '/', name: 'default', methods: ['GET'])]
    public function index(Request $request): Response
    {
        return $this->redirectToRoute("about", ['_locale' => 'fr']);
    }

    #[Route(path: '/{_locale}/', name: 'default_locale', methods: ['GET'])]
    public function index_locale(Request $request): Response
    {
        return $this->redirectToRoute("about");
    }

    #[Route(path: '/{_locale}/about', name: 'about', methods: ['GET'])]
    public function about(Request $request): Response
    {
        $locale = $request->getLocale();
        return $this->render(
            "pages/about/about.$locale.html.twig");
    }

    #[Route(path: '/{_locale}/copyright', name: 'copyright', methods: ['GET'])]
    public function copyright(Request $request): Response
    {
        $locale = $request->getLocale();
        return $this->render(
            "pages/copyright/copyright.$locale.html.twig");
    }

    #[Route(path: '/{_locale}/contact', name: 'contact', methods: ['GET'])]
    public function contact(Request $request): Response
    {
        $locale = $request->getLocale();
        return $this->render(
            "pages/contact/contact.$locale.html.twig");
    }

    #[Route(path: '/{_locale}/colophon', name: 'colophon', methods: ['GET'])]
    public function colophon(Request $request): Response
    {
        $locale = $request->getLocale();
        return $this->render(
            "pages/colophon/colophon.$locale.html.twig");
    }
}
