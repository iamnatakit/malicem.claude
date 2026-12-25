<?php

namespace App\Form;

use App\Entity\Company;
use App\Entity\Contact;
use App\Entity\Deal;
use App\Enum\DealStage;
use App\Repository\CompanyRepository;
use App\Repository\ContactRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DealType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class)
            ->add('amount', NumberType::class, ['input' => 'string', 'scale' => 2, 'html5' => true, 'attr' => ['min' => 0, 'step' => '0.01']])
            ->add('stage', EnumType::class, ['class' => DealStage::class, 'choice_label' => static fn (DealStage $stage) => $stage->label()])
            ->add('expectedCloseDate', DateType::class, ['widget' => 'single_text', 'input' => 'datetime_immutable', 'required' => false])
            ->add('company', EntityType::class, [
                'class' => Company::class,
                'choice_label' => 'name',
                'query_builder' => static fn (CompanyRepository $r) => $r->createQueryBuilder('c')->orderBy('c.name'),
                'placeholder' => 'No company',
                'required' => false,
            ])
            ->add('contact', EntityType::class, [
                'class' => Contact::class,
                'choice_label' => 'fullName',
                'query_builder' => static fn (ContactRepository $r) => $r->createQueryBuilder('c')->orderBy('c.lastName')->addOrderBy('c.firstName'),
                'placeholder' => 'No contact',
                'required' => false,
            ])
            ->add('notes', TextareaType::class, ['required' => false, 'attr' => ['rows' => 5]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Deal::class]);
    }
}
