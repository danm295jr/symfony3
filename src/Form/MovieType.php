<?php

namespace App\Form;

use App\Entity\Actor;
use App\Entity\Director;
use App\Entity\Genre;
use App\Entity\Movie;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class MovieType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Название',
                'required' => false, // проверяет серверная валидация (Assert), а не браузер
                'attr' => ['maxlength' => 150],
            ])
            ->add('releaseYear', IntegerType::class, [
                'label' => 'Год выпуска',
                'required' => false,
                'invalid_message' => 'Год выпуска должен быть целым числом.',
            ])
            ->add('duration', IntegerType::class, [
                'label' => 'Длительность, мин',
                'required' => false,
                'invalid_message' => 'Длительность должна быть целым числом минут.',
            ])
            ->add('rating', NumberType::class, [
                'label' => 'Рейтинг (0–10)',
                'required' => false,
                'html5' => true,
                'scale' => 1,
                'attr' => ['step' => '0.1', 'min' => 0, 'max' => 10],
                'invalid_message' => 'Рейтинг должен быть числом, например 8.5.',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Описание',
                'required' => false,
                'attr' => ['rows' => 5],
            ])
            ->add('genre', EntityType::class, [
                'class' => Genre::class,
                'choice_label' => 'name',
                'label' => 'Жанр',
                'placeholder' => '— выберите жанр —',
                'required' => false,
            ])
            ->add('director', EntityType::class, [
                'class' => Director::class,
                'choice_label' => 'fullName',
                'label' => 'Режиссёр',
                'placeholder' => '— не указан —',
                'required' => false,
            ])
            ->add('actors', EntityType::class, [
                'class' => Actor::class,
                'choice_label' => 'fullName',
                'label' => 'Актёры (Ctrl — выбрать несколько)',
                'multiple' => true,
                'required' => false,
                'by_reference' => false, // чтобы вызывались addActor()/removeActor()
                'attr' => ['size' => 6],
            ])
            ->add('posterFile', FileType::class, [
                'label' => 'Постер (JPG, PNG или WebP, до 2 МБ)',
                'mapped' => false,
                'required' => false,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'upload_max_size_message' => static fn (): string => 'Файл слишком большой. Выберите изображение до 2 МБ.',
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        maxSizeMessage: 'Файл слишком большой ({{ size }} {{ suffix }}). Максимум — {{ limit }} {{ suffix }}.',
                        mimeTypesMessage: 'Загрузите изображение в формате JPG, PNG или WebP.',
                    ),
                ],
            ]);

        if ($options['allow_remove_poster']) {
            $builder->add('removePoster', CheckboxType::class, [
                'label' => 'Удалить текущий постер',
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Movie::class,
            'allow_remove_poster' => false,
            'csrf_message' => 'Недействительный CSRF-токен. Обновите страницу и повторите попытку.',
        ]);
        $resolver->setAllowedTypes('allow_remove_poster', 'bool');
    }
}
