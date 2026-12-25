<?php

namespace App\Form;

use App\Entity\Company;
use App\Entity\Contact;
use App\Repository\CompanyRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'ชื่อ'])
            ->add('lastName', TextType::class, ['label' => 'นามสกุล'])
            ->add('email', EmailType::class, ['label' => 'อีเมล', 'required' => false])
            ->add('phone', TelType::class, ['label' => 'เบอร์โทร', 'required' => false])
            ->add('jobTitle', TextType::class, ['label' => 'ตำแหน่ง', 'required' => false])
            ->add('company', EntityType::class, [
                'label' => 'บริษัท',
                'class' => Company::class,
                'choice_label' => 'name',
                'query_builder' => static fn (CompanyRepository $r) => $r->createQueryBuilder('c')->orderBy('c.name'),
                'placeholder' => 'ไม่ระบุบริษัท',
                'required' => false,
            ])
            ->add('notes', TextareaType::class, ['label' => 'บันทึกเพิ่มเติม', 'required' => false, 'attr' => ['rows' => 5]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Contact::class]);
    }
}
