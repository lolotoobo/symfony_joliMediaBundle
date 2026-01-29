<?php

namespace App\Controller\Api;

use App\Entity\Post;
use App\Repository\PostRepository;
use JoliCode\MediaBundle\Resolver\Resolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/api/posts')]
final class PostController extends AbstractController
{
    private const IMAGE_SIZES = ['small', 'medium', 'large', 'full_width'];

    public function __construct(
        private readonly PostRepository $postRepository,
        private readonly Resolver $mediaResolver,
    ) {}

    #[Route('', name: 'api_posts_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $posts = $this->postRepository->findAll();

        $data = array_map(fn(Post $post) => $this->serializePost($post), $posts);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'api_posts_show', methods: ['GET'])]
    public function show(Post $post): JsonResponse
    {
        return $this->json($this->serializePost($post));
    }

    private function serializePost(Post $post): array
    {
        return [
            'id' => $post->getId(),
            'title' => $post->getTitle(),
            'content' => $post->getContent(),
            'images' => $this->getImageUrls($post),
        ];
    }

    private function getImageUrls(Post $post): ?array
    {
        $media = $post->getImage();

        if ($media === null) {
            return null;
        }

        $urls = [];

        foreach (self::IMAGE_SIZES as $size) {
            try {
                $variation = $media->createVariation($size);
                $urls[$size] = $variation->getUrl(UrlGeneratorInterface::ABSOLUTE_URL);
            } catch (\Exception) {
                $urls[$size] = null;
            }
        }

        return $urls;
    }
}
