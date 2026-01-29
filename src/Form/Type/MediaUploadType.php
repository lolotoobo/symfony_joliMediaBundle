<?php

namespace App\Form\Type;

use JoliCode\MediaBundle\Library\LibraryContainer;
use JoliCode\MediaBundle\Model\Media;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MediaUploadType extends AbstractType
{
    public function __construct(
        private readonly LibraryContainer $libraryContainer,
        private readonly string $mediaDirectory,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Transform Media to null for view (file input cannot display existing file)
        $builder->addModelTransformer(new CallbackTransformer(
            fn ($media) => null, // Model to View: always null (file input is empty)
            fn ($data) => $data  // View to Model: pass through (handled by event listener)
        ));

        $builder->addEventListener(FormEvents::SUBMIT, function (FormEvent $event): void {
            $uploadedFile = $event->getData();
            $form = $event->getForm();
            $parent = $form->getParent();

            if (!$uploadedFile instanceof UploadedFile) {
                // No file uploaded, keep the existing value
                $existingData = $parent?->getData();
                if ($existingData !== null) {
                    $getter = 'get' . ucfirst($form->getName());
                    if (method_exists($existingData, $getter)) {
                        $event->setData($existingData->$getter());
                    }
                }
                return;
            }

            // Upload the file and create a Media object
            $media = $this->uploadFile($uploadedFile);
            $event->setData($media);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'required' => false,
            'attr' => ['accept' => 'image/*'],
        ]);
    }

    public function getParent(): string
    {
        return FileType::class;
    }

    private function uploadFile(UploadedFile $file): Media
    {
        $library = $this->libraryContainer->get('default');
        $storage = $library->getOriginalStorage();

        $relativePath = $this->generateFilename($file);

        // Create directory if needed
        $targetDir = $this->mediaDirectory . '/' . dirname($relativePath);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        // Move the uploaded file directly (avoids MimeTypeGuesser issue)
        $file->move($targetDir, basename($relativePath));

        // Resolve the media from the storage
        return $storage->resolve($relativePath);
    }

    private function generateFilename(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension();
        $basename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeBasename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $basename);

        return sprintf('%s/%s_%s.%s',
            date('Y/m'),
            $safeBasename,
            uniqid(),
            $extension
        );
    }
}
