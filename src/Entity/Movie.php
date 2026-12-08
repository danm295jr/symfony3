<?php

namespace App\Entity;

use App\Repository\MovieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Основная сущность — фильм.
 *
 * Поля (6): title, releaseYear, duration, rating, description, poster.
 * Служебные: createdAt, updatedAt.
 * Связи (3): genre (многие к одному), director (многие к одному),
 *            actors (многие ко многим).
 */
#[ORM\Entity(repositoryClass: MovieRepository::class)]
#[ORM\Table(name: 'movies')]
#[ORM\UniqueConstraint(name: 'uq_movie_title_year', columns: ['title', 'release_year'])]
#[UniqueEntity(
    fields: ['title', 'releaseYear'],
    message: 'Фильм с таким названием и годом выпуска уже есть в каталоге.',
    errorPath: 'title',
)]
class Movie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Укажите название фильма.')]
    #[Assert\Length(
        min: 2,
        max: 150,
        minMessage: 'Название должно содержать не менее {{ limit }} символов.',
        maxMessage: 'Название не должно быть длиннее {{ limit }} символов.',
    )]
    private ?string $title = null;

    #[ORM\Column(name: 'release_year', type: Types::SMALLINT)]
    #[Assert\NotNull(message: 'Укажите год выпуска.')]
    #[Assert\Range(min: 1888, max: 2100, notInRangeMessage: 'Год выпуска должен быть от {{ min }} до {{ max }}.')]
    private ?int $releaseYear = null;

    /** Длительность в минутах. */
    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\NotNull(message: 'Укажите длительность фильма.')]
    #[Assert\Range(min: 1, max: 600, notInRangeMessage: 'Длительность должна быть от {{ min }} до {{ max }} минут.')]
    private ?int $duration = null;

    #[ORM\Column(type: Types::FLOAT)]
    #[Assert\NotNull(message: 'Укажите рейтинг.')]
    #[Assert\Range(min: 0, max: 10, notInRangeMessage: 'Рейтинг должен быть от {{ min }} до {{ max }}.')]
    private ?float $rating = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Добавьте описание фильма.')]
    #[Assert\Length(
        min: 10,
        max: 2000,
        minMessage: 'Описание должно содержать не менее {{ limit }} символов.',
        maxMessage: 'Описание не должно быть длиннее {{ limit }} символов.',
    )]
    private ?string $description = null;

    /** Имя файла постера в public/uploads/posters (или null, если постера нет). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $poster = null;

    #[ORM\ManyToOne(targetEntity: Genre::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите жанр.')]
    private ?Genre $genre = null;

    #[ORM\ManyToOne(targetEntity: Director::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Director $director = null;

    /** @var Collection<int, Actor> */
    #[ORM\ManyToMany(targetEntity: Actor::class)]
    #[ORM\JoinTable(name: 'movie_actor')]
    private Collection $actors;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->actors = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getReleaseYear(): ?int
    {
        return $this->releaseYear;
    }

    public function setReleaseYear(?int $releaseYear): static
    {
        $this->releaseYear = $releaseYear;

        return $this;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function setDuration(?int $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getRating(): ?float
    {
        return $this->rating;
    }

    public function setRating(?float $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPoster(): ?string
    {
        return $this->poster;
    }

    public function setPoster(?string $poster): static
    {
        $this->poster = $poster;

        return $this;
    }

    public function getGenre(): ?Genre
    {
        return $this->genre;
    }

    public function setGenre(?Genre $genre): static
    {
        $this->genre = $genre;

        return $this;
    }

    public function getDirector(): ?Director
    {
        return $this->director;
    }

    public function setDirector(?Director $director): static
    {
        $this->director = $director;

        return $this;
    }

    /** @return Collection<int, Actor> */
    public function getActors(): Collection
    {
        return $this->actors;
    }

    public function addActor(Actor $actor): static
    {
        if (!$this->actors->contains($actor)) {
            $this->actors->add($actor);
        }

        return $this;
    }

    public function removeActor(Actor $actor): static
    {
        $this->actors->removeElement($actor);

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}
