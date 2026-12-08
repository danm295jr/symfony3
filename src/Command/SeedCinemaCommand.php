<?php

namespace App\Command;

use App\Entity\Actor;
use App\Entity\Director;
use App\Entity\Genre;
use App\Entity\Movie;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-cinema',
    description: 'Добавляет тестовые жанры, режиссёров, актёров и фильмы',
)]
class SeedCinemaCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->em->getRepository(Genre::class)->count([]) > 0) {
            $io->warning('Справочники уже заполнены, тестовые данные не добавлены.');

            return Command::SUCCESS;
        }

        $genres = [];
        foreach (['Фантастика', 'Драма', 'Боевик', 'Комедия', 'Триллер'] as $name) {
            $genres[$name] = new Genre($name);
            $this->em->persist($genres[$name]);
        }

        $directors = [];
        foreach (['Кристофер Нолан', 'Лана Вачовски', 'Дени Вильнёв'] as $name) {
            $directors[$name] = new Director($name);
            $this->em->persist($directors[$name]);
        }

        $actors = [];
        foreach ([
            'Леонардо ДиКаприо', 'Киану Ривз', 'Мэттью Макконахи',
            'Кристиан Бэйл', 'Хью Джекман', 'Райан Гослинг',
        ] as $name) {
            $actors[$name] = new Actor($name);
            $this->em->persist($actors[$name]);
        }

        // [название, год, минут, рейтинг, описание, жанр, режиссёр, [актёры]]
        $movies = [
            ['Inception', 2010, 148, 8.8,
                'Вор, который крадёт секреты через сны, получает задание внедрить идею в чужое подсознание.',
                'Фантастика', 'Кристофер Нолан', ['Леонардо ДиКаприо']],
            ['The Matrix', 1999, 136, 8.7,
                'Хакер узнаёт, что привычный мир — это симуляция, и присоединяется к восстанию против машин.',
                'Фантастика', 'Лана Вачовски', ['Киану Ривз']],
            ['Interstellar', 2014, 169, 8.7,
                'Группа астронавтов отправляется через червоточину на поиски новой планеты для человечества.',
                'Фантастика', 'Кристофер Нолан', ['Мэттью Макконахи']],
            ['The Prestige', 2006, 130, 8.5,
                'Два фокусника-соперника ведут опасную борьбу за создание лучшего трюка.',
                'Триллер', 'Кристофер Нолан', ['Кристиан Бэйл', 'Хью Джекман']],
        ];

        foreach ($movies as [$title, $year, $duration, $rating, $description, $genre, $director, $cast]) {
            $movie = (new Movie())
                ->setTitle($title)
                ->setReleaseYear($year)
                ->setDuration($duration)
                ->setRating($rating)
                ->setDescription($description)
                ->setGenre($genres[$genre])
                ->setDirector($directors[$director]);

            foreach ($cast as $actorName) {
                $movie->addActor($actors[$actorName]);
            }

            $this->em->persist($movie);
        }

        $this->em->flush();

        $io->success('Добавлено: 5 жанров, 3 режиссёра, 6 актёров, 4 фильма.');

        return Command::SUCCESS;
    }
}
