<?php

namespace App\Controller\Admin;

use App\Entity\Post;
use App\Form\PostType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/post')]
final class PostController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    #[Route('/', name: 'app_admin_post_index')]
    public function index(): Response
    {
        $posts = $this->em->getRepository(Post::class)->findAll();

        return $this->render('admin/post/index.html.twig', [
            'posts' => $posts,
        ]);
    }

    #[Route('/create', name: 'app_admin_post_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $post = new Post();
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($post);
            $this->em->flush();

            $this->addFlash('success', 'Post créé avec succès.');

            return $this->redirectToRoute('app_admin_post_show', ['post' => $post->getId()]);
        }

        return $this->render('admin/post/create.html.twig', [
            'post' => $post,
            'form' => $form,
        ]);
    }

    #[Route('/{post}', name: 'app_admin_post_show', requirements: ['post' => '\d+'])]
    public function show(Post $post): Response
    {
        return $this->render('admin/post/show.html.twig', [
            'post' => $post,
        ]);
    }

    #[Route('/{post}/edit', name: 'app_admin_post_edit', requirements: ['post' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Post $post): Response
    {
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();

            $this->addFlash('success', 'Post modifié avec succès.');

            return $this->redirectToRoute('app_admin_post_show', ['post' => $post->getId()]);
        }

        return $this->render('admin/post/edit.html.twig', [
            'post' => $post,
            'form' => $form,
        ]);
    }

    #[Route('/{post}/delete', name: 'app_admin_post_delete', requirements: ['post' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Post $post): Response
    {
        if ($this->isCsrfTokenValid('delete' . $post->getId(), $request->request->get('_token'))) {
            $this->em->remove($post);
            $this->em->flush();

            $this->addFlash('success', 'Post supprimé avec succès.');
        }

        return $this->redirectToRoute('app_admin_post_index');
    }
}
