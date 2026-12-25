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
        $thisYear = (int) date('Y');
        $years = range($thisYear - 5, $thisYear + 10);
        // Keep an older or later year selectable, or saving the form would clear the date.
        $currentYear = $builder->getData()?->getExpectedCloseDate()?->format('Y');
        if ($currentYear && !\in_array((int) $currentYear, $years, true)) {
            $years[] = (int) $currentYear;
            sort($years);
        }

        $builder
            ->add('title', TextType::class, ['label' => 'ชื่อดีล'])
            ->add('amount', NumberType::class, ['label' => 'มูลค่า', 'input' => 'string', 'scale' => 2, 'html5' => true, 'attr' => ['min' => 0, 'step' => '0.01']])
            ->add('stage', EnumType::class, ['label' => 'ขั้น', 'class' => DealStage::class, 'choice_label' => static fn (DealStage $stage) => $stage->label()])
            ->add('expectedCloseDate', BuddhistDateType::class, ['label' => 'วันที่คาดว่าจะปิด', 'years' => $years, 'required' => false])
            ->add('company', EntityType::class, [
                'label' => 'บริษัท',
                'class' => Company::class,
                'choice_label' => 'name',
                'query_builder' => static fn (CompanyRepository $r) => $r->createQueryBuilder('c')->orderBy('c.name'),
                'placeholder' => 'ไม่ระบุบริษัท',
                'required' => false,
            ])
            ->add('contact', EntityType::class, [
                'label' => 'ผู้ติดต่อ',
                'class' => Contact::class,
                'choice_label' => 'fullName',
                'query_builder' => static fn (ContactRepository $r) => $r->createQueryBuilder('c')->orderBy('c.lastName')->addOrderBy('c.firstName'),
                'placeholder' => 'ไม่ระบุผู้ติดต่อ',
                'required' => false,
            ])
            ->add('notes', TextareaType::class, ['label' => 'บันทึกเพิ่มเติม', 'required' => false, 'attr' => ['rows' => 5]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Deal::class]);
    }
}
