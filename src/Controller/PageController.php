<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->render('pages/home.html.twig');
    }

    #[Route('/ficha-tecnica', name: 'app_ficha_tecnica', methods: ['GET'])]
    public function fichaTecnica(): Response
    {
        return $this->render('pages/ficha_tecnica.html.twig');
    }

    #[Route('/preguntas-frecuentes', name: 'app_faq', methods: ['GET'])]
    public function faq(): Response
    {
        return $this->render('pages/faq.html.twig');
    }

    #[Route('/guia', name: 'app_guia', methods: ['GET'])]
    public function guia(): Response
    {
        return $this->render('pages/guia.html.twig');
    }

    #[Route('/noticias', name: 'app_noticias', methods: ['GET'])]
    public function noticias(): Response
    {
        return $this->render('pages/noticias.html.twig');
    }

    #[Route(
        '/noticias/{slug}',
        name: 'app_noticia',
        requirements: ['slug' => '[a-z0-9-]+'],
        defaults: ['slug' => 'zverev-y-melo-campeones-de-dobles-en-acapulco'],
        methods: ['GET'],
    )]
    public function noticia(string $slug): Response
    {
        return $this->render('pages/noticia.html.twig', ['slug' => $slug]);
    }
}
