<?php

namespace App\Form;

use App\Entity\Company;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CompanyType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'ชื่อบริษัท'])
            ->add('website', UrlType::class, ['label' => 'เว็บไซต์', 'required' => false, 'default_protocol' => 'https'])
            ->add('phone', TelType::class, ['label' => 'เบอร์โทร', 'required' => false])
            ->add('industry', TextType::class, ['label' => 'อุตสาหกรรม', 'required' => false])
            ->add('notes', TextareaType::class, ['label' => 'บันทึกเพิ่มเติม', 'required' => false, 'attr' => ['rows' => 5]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Company::class]);
    }
}
