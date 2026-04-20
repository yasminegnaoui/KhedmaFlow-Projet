<?php

namespace App\Form;

use App\Entity\Commentaire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CommentaireType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('contenu', TextareaType::class, [
                'required' => true, // Changé à true car normalement requis
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le commentaire ne peut pas être vide']),
                    new Assert\Length([
                        'min' => 2,
                        'minMessage' => 'Le commentaire doit contenir au moins {{ limit }} caractères',
                        'max' => 1000,
                        'maxMessage' => 'Le commentaire ne peut pas dépasser {{ limit }} caractères',
                    ]),
                ],
                'attr' => [
                    'id' => 'commentaire_contenu',
                    'rows' => 4,
                    'placeholder' => 'Votre commentaire...'
                ]
            ])
            ->add('dateCommentaire', DateType::class, [
                'required' => false,
                'widget' => 'single_text',
                'html5' => true,
                'constraints' => [
                    new Assert\Callback(function ($date, $context) {
                        if ($date) {
                            if ($date instanceof \DateTimeInterface) {
                                $currentYear = (int) date('Y');
                                if ((int) $date->format('Y') !== $currentYear) {
                                    $context->buildViolation('La date doit être dans l\'année ' . $currentYear)
                                        ->addViolation();
                                }
                            } else {
                                $context->buildViolation('La date n\'est pas valide')->addViolation();
                            }
                        }
                    }),
                ],
                'attr' => [
                    'id' => 'commentaire_date',
                ]
            ])
            // SUPPRIMEZ ces lignes :
            // ->add('createdAt', null, [...])
            // ->add('publication', EntityType::class, [...])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Commentaire::class,
        ]);
    }
}