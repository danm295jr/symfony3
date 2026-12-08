<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Form\MovieType;
use App\Repository\MovieRepository;
use App\Service\PosterUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MovieController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): RedirectResponse
    {
        return $this->redirectToRoute('app_movie_index');
    }

    // READ: список
    #[Route('/movies', name: 'app_movie_index', methods: ['GET'])]
    public function index(Request $request, MovieRepository $movies): Response
    {
        $q = trim($request->query->getString('q'));

        return $this->render('movie/index.html.twig', [
            'movies' => $movies->search($q),
            'q' => $q,
        ]);
    }

    // CREATE
    #[Route('/movies/new', name: 'app_movie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, PosterUploader $uploader): Response
    {
        $movie = new Movie();
        $form = $this->createForm(MovieType::class, $movie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('posterFile')->getData();

            if ($file instanceof UploadedFile) {
                try {
                    $movie->setPoster($uploader->upload($file));
                } catch (FileException) {
                    $this->addFlash('danger', 'Не удалось сохранить файл постера. Попробуйте ещё раз.');

                    return $this->render('movie/new.html.twig', ['form' => $form]);
                }
            }

            try {
                $em->persist($movie);
                $em->flush();
            } catch (\Throwable $e) {
                $uploader->remove($movie->getPoster()); // не оставляем «осиротевший» файл
                throw $e;
            }

            $this->addFlash('success', sprintf('Фильм «%s» успешно добавлен в каталог.', $movie->getTitle()));

            return $this->redirectToRoute('app_movie_show', ['id' => $movie->getId()]);
        }

        if ($form->isSubmitted()) {
            $this->addFlash('warning', 'Фильм не сохранён: исправьте ошибки в форме.');
        }

        return $this->render('movie/new.html.twig', ['form' => $form]);
    }

    // READ: один фильм
    #[Route('/movies/{id}', name: 'app_movie_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Movie $movie): Response
    {
        return $this->render('movie/show.html.twig', ['movie' => $movie]);
    }

    // UPDATE
    #[Route('/movies/{id}/edit', name: 'app_movie_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Movie $movie, EntityManagerInterface $em, PosterUploader $uploader): Response
    {
        $form = $this->createForm(MovieType::class, $movie, [
            'allow_remove_poster' => $movie->getPoster() !== null,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $oldPoster = $movie->getPoster();
            $newPoster = null;
            $file = $form->get('posterFile')->getData();
            $removeRequested = $form->has('removePoster') && $form->get('removePoster')->getData();

            if ($file instanceof UploadedFile) {
                try {
                    $newPoster = $uploader->upload($file);
                } catch (FileException) {
                    $this->addFlash('danger', 'Не удалось сохранить файл постера. Попробуйте ещё раз.');

                    return $this->render('movie/edit.html.twig', ['movie' => $movie, 'form' => $form]);
                }
                $movie->setPoster($newPoster);
            } elseif ($removeRequested) {
                $movie->setPoster(null);
            }

            $movie->setUpdatedAt(new \DateTimeImmutable());

            try {
                $em->flush();
            } catch (\Throwable $e) {
                $uploader->remove($newPoster);
                throw $e;
            }

            // Старый файл удаляем только после успешного сохранения в БД
            if ($oldPoster !== null && $oldPoster !== $movie->getPoster()) {
                $uploader->remove($oldPoster);
                $this->addFlash('info', $newPoster !== null ? 'Постер заменён на новый.' : 'Постер удалён.');
            }

            $this->addFlash('success', sprintf('Фильм «%s» успешно обновлён.', $movie->getTitle()));

            return $this->redirectToRoute('app_movie_show', ['id' => $movie->getId()]);
        }

        if ($form->isSubmitted()) {
            $this->addFlash('warning', 'Изменения не сохранены: исправьте ошибки в форме.');
        }

        return $this->render('movie/edit.html.twig', ['movie' => $movie, 'form' => $form]);
    }

    // DELETE (только POST + CSRF-токен)
    #[Route('/movies/{id}/delete', name: 'app_movie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Movie $movie, EntityManagerInterface $em, PosterUploader $uploader): Response
    {
        $token = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('delete' . $movie->getId(), $token)) {
            $this->addFlash('danger', 'Недействительный CSRF-токен. Удаление отменено.');

            return $this->redirectToRoute('app_movie_show', ['id' => $movie->getId()]);
        }

        $title = $movie->getTitle();
        $poster = $movie->getPoster();

        $em->remove($movie);
        $em->flush();

        $uploader->remove($poster);

        $this->addFlash('success', sprintf('Фильм «%s» удалён.', $title));

        return $this->redirectToRoute('app_movie_index');
    }
}
